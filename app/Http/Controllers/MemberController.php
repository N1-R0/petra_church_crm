<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMemberRequest;
use App\Models\Household;
use App\Models\Member;
use App\Models\MinistryGroup;
use App\Models\PastoralNote;
use App\Models\PrayerRequest;
use App\Models\Testimony;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MemberController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Member::class);

        $members = Member::query()
            ->with(['household:id,name', 'ministryGroups:id,name'])
            ->search((string) $request->string('search'))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->gender, fn ($q, $v) => $q->where('gender', $v))
            ->when($request->joined_from, fn ($q, $v) => $q->whereDate('join_date', '>=', $v))
            ->when($request->joined_to, fn ($q, $v) => $q->whereDate('join_date', '<=', $v))
            ->orderBy(
                in_array($request->input('sort'), ['first_name', 'last_name', 'join_date', 'status'], true) ? $request->input('sort') : 'last_name',
                $request->input('direction') === 'desc' ? 'desc' : 'asc'
            )
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Members/Index', [
            'members' => $members,
            'filters' => $request->only('search', 'status', 'gender', 'joined_from', 'joined_to', 'sort', 'direction'),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Member::class);

        $households = Household::whereIn('name', ['Media Team', 'Social Media Team', 'Choir', 'Prayer Team', 'Ushering Team', 'Welfare Team', 'Youth Team'])
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('Members/Form', [
            'member' => null,
            'households' => $households,
            'ministryGroups' => MinistryGroup::where('status', 'active')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreMemberRequest $request): RedirectResponse
    {
        $this->authorize('create', Member::class);

        $member = DB::transaction(function () use ($request) {
            $data = $request->safe()->except(['ministry_group_ids', 'photo', 'remove_photo']);
            if ($request->hasFile('photo')) {
                $photoUrl = $this->storePassportPhoto($request->file('photo'), $request);
                $data['photo_url'] = $photoUrl;
                $data['passport_photo'] = $photoUrl;
            }
            $m = Member::create($data);
            if (isset($data['photo_url']) && str_starts_with($data['photo_url'], 'private:')) {
                $m->update([
                    'photo_url' => route('members.photo.show', $m),
                    'passport_photo' => $data['passport_photo'],
                ]);
            }
            $m->ministryGroups()->sync($request->input('ministry_group_ids', []));

            return $m;
        });

        return redirect()->route('members.show', $member)->with('success', 'Member created successfully.');
    }

    public function show(Request $request, Member $member): Response
    {
        $this->authorize('view', $member);

        $user = $request->user();
        $canViewIndividualGiving = (bool) config('features.giving')
            && $user
            && ($user->member_id === $member->id || $user->hasPermission('view_named_contributions'));

        $canRecordContribution = (bool) config('features.giving')
            && $user
            && $user->hasPermission('record_contribution');

        $canViewPastoralHistory = $user && $user->hasPermission('view_member_pastoral_history');

        $relations = [
            'household',
            'ministryGroups',
            'attendanceRecords' => fn ($q) => $q->latest('attendance_date')->limit(20),
            'communications' => fn ($q) => $q->latest('sent_at')->limit(20),
        ];

        // Strictly never load donations into the Member model unless authorized
        if ($canViewIndividualGiving) {
            $relations['donations'] = fn ($q) => $q->latest('donation_date')->limit(20);
        }

        $member->load($relations);

        if ($canViewPastoralHistory && $user->can('viewAny', PastoralNote::class)) {
            $member->load(['pastoralNotes' => fn ($q) => $q->with('author:id,name')->latest('note_date')]);
        }

        $pastoralSupport = null;
        if ($canViewPastoralHistory) {
            $canSeeRestrictedText = $user->hasPermission('view_restricted_prayer_details');
            $prayers = PrayerRequest::query()
                ->where('member_id', $member->id)
                ->with('assignedUser:id,name')
                ->latest()
                ->limit(15)
                ->get()
                ->map(fn (PrayerRequest $pr) => [
                    'id' => $pr->id,
                    'reference' => $pr->referenceCode(),
                    'category' => $pr->category ?: 'General',
                    'status' => $pr->status,
                    'confidentiality_level' => $pr->confidentiality_level,
                    'request_text' => $canSeeRestrictedText ? $pr->request_text : 'Restricted Prayer Request',
                    'assigned_to_name' => $pr->assignedUser?->name,
                    'submitted_at' => ($pr->submitted_at ?? $pr->created_at)?->toDateString(),
                    'followed_up_at' => $pr->followed_up_at?->toDateString(),
                    'follow_up_due_at' => $pr->follow_up_due_at?->toDateString(),
                ]);

            $testimonies = Testimony::query()
                ->where('member_id', $member->id)
                ->latest()
                ->limit(10)
                ->get()
                ->map(fn (Testimony $t) => [
                    'id' => $t->id,
                    'reference' => $t->referenceCode(),
                    'category' => $t->category ?: 'General',
                    'status' => $t->status,
                    'testimony_text' => $t->redacted_text ?: $t->testimony_text,
                    'occurred_at' => $t->occurred_at?->toDateString(),
                ]);

            $pastoralSupport = [
                'prayerRequests' => $prayers,
                'testimonies' => $testimonies,
                'lastPastoralContact' => $prayers->firstWhere('followed_up_at')['followed_up_at'] ?? null,
                'nextFollowUp' => $prayers->firstWhere('follow_up_due_at')['follow_up_due_at'] ?? null,
            ];
        }

        return Inertia::render('Members/Show', [
            'member' => $member,
            'showDonations' => $canViewIndividualGiving,
            'pastoralSupport' => $pastoralSupport,
            'can' => [
                'edit' => $user->can('update', $member),
                'delete' => $user->can('delete', $member),
                'viewPastoralNotes' => $canViewPastoralHistory && $user->can('viewAny', PastoralNote::class),
                'viewPastoralSupport' => $canViewPastoralHistory,
                'recordContribution' => $canRecordContribution,
            ],
        ]);
    }

    public function edit(Member $member): Response
    {
        $this->authorize('update', $member);

        $member->load('ministryGroups:id');

        $households = Household::whereIn('name', ['Media Team', 'Social Media Team', 'Choir', 'Prayer Team', 'Ushering Team', 'Welfare Team', 'Youth Team'])
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('Members/Form', [
            'member' => $member,
            'households' => $households,
            'ministryGroups' => MinistryGroup::where('status', 'active')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(StoreMemberRequest $request, Member $member): RedirectResponse
    {
        $this->authorize('update', $member);

        DB::transaction(function () use ($request, $member) {
            $data = $request->safe()->except(['ministry_group_ids', 'photo', 'remove_photo']);
            if ($request->boolean('remove_photo')) {
                $data['photo_url'] = null;
                $data['passport_photo'] = null;
            }
            if ($request->hasFile('photo')) {
                $storagePath = $this->storePassportPhoto($request->file('photo'), $request);
                $data['photo_url'] = route('members.photo.show', $member);
                $data['passport_photo'] = $storagePath;
            }
            $member->update($data);
            $member->ministryGroups()->sync($request->input('ministry_group_ids', []));
        });

        return redirect()->route('members.show', $member)->with('success', 'Member updated successfully.');
    }

    public function updatePhoto(Request $request, Member $member): RedirectResponse
    {
        $this->authorize('update', $member);
        $request->validate([
            'photo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048'],
        ]);

        $storagePath = $this->storePassportPhoto($request->file('photo'), $request);
        $member->update([
            'photo_url' => route('members.photo.show', $member),
            'passport_photo' => $storagePath,
        ]);

        return back()->with('success', 'Passport photograph updated successfully.');
    }

    public function showPhoto(Request $request, Member $member): BinaryFileResponse
    {
        $this->authorize('view', $member);

        $path = (string) ($member->passport_photo ?: '');
        if (str_starts_with($path, 'private:')) {
            $relative = substr($path, strlen('private:'));
            if (Storage::disk('local')->exists($relative)) {
                return response()->file(Storage::disk('local')->path($relative));
            }
        }

        if (str_starts_with($path, '/uploads/passports/')) {
            $publicFile = public_path(ltrim($path, '/'));
            if (is_file($publicFile)) {
                return response()->file($publicFile);
            }
        }

        abort(404);
    }

    private function storePassportPhoto(UploadedFile $file, Request $request): string
    {
        // Verify actual image header bytes to block disguised executable payloads
        $imageInfo = @getimagesize($file->getRealPath());
        $allowedMime = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (! is_array($imageInfo) || empty($imageInfo['mime']) || ! isset($allowedMime[$imageInfo['mime']])) {
            abort(422, 'Invalid image file.');
        }

        $ext = $allowedMime[$imageInfo['mime']];
        $filename = Str::uuid()->toString().'.'.$ext;
        $relativePath = 'passports/'.$filename;

        Storage::disk('local')->putFileAs('passports', $file, $filename);

        return 'private:'.$relativePath;
    }

    public function destroy(Member $member): RedirectResponse
    {
        $this->authorize('delete', $member);
        $member->delete();

        return redirect()->route('members.index')->with('success', 'Member archived.');
    }
}
