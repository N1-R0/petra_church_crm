<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ConsentRecord;
use App\Models\Member;
use App\Models\OutreachContact;
use App\Models\OutreachEncounter;
use App\Models\OutreachFollowUp;
use App\Models\OutreachSession;
use App\Models\PrayerRequest;
use App\Models\User;
use App\Notifications\OutreachSessionScheduledNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class OutreachController extends Controller
{
    public function index(Request $request, string $initialTab = 'dashboard'): Response
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessOutreach(), 403);

        $requestedTab = (string) $request->query('tab', $initialTab);
        if (! in_array($requestedTab, ['dashboard', 'contacts', 'followups', 'sessions', 'prayers', 'broadcast'], true)) {
            $requestedTab = 'dashboard';
        }

        $now = now();
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfMonth();

        $sessionsThisMonth = OutreachSession::query()
            ->whereBetween('outreach_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->count();

        $contactsReached = OutreachEncounter::query()->count();
        $newUniqueContacts = OutreachContact::query()->count();
        $followUpsRequired = OutreachContact::query()
            ->whereIn('status', ['New', 'Follow-up Required', 'Awaiting Response'])
            ->where('do_not_contact', false)
            ->count();

        $followUpsCompleted = OutreachFollowUp::query()
            ->where('status', 'Completed')
            ->count();

        $overdueFollowUps = OutreachFollowUp::query()
            ->whereIn('status', ['Pending', 'In Progress'])
            ->whereNotNull('due_at')
            ->where('due_at', '<', $now->copy()->startOfDay())
            ->count();

        $visitedPetra = OutreachContact::query()
            ->whereIn('status', ['Visited Petra', 'Connected', 'Converted to Member'])
            ->count();

        $connectedCount = OutreachContact::query()
            ->whereIn('status', ['Connected', 'Converted to Member'])
            ->count();

        $convertedCount = OutreachContact::query()
            ->where('status', 'Converted to Member')
            ->orWhereNotNull('linked_member_id')
            ->count();

        $followedUpCount = OutreachContact::query()
            ->whereIn('status', ['Contacted', 'Awaiting Response', 'Visited Petra', 'Connected', 'Converted to Member'])
            ->count();

        $contactsByArea = OutreachContact::query()
            ->selectRaw('area, count(*) as total')
            ->groupBy('area')
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'area' => $row->area ?: 'Unspecified',
                'count' => (int) $row->total,
            ]);

        $sessions = OutreachSession::query()
            ->with(['leadUser:id,name', 'engagementOfficer:id,name', 'loggingOfficer:id,name'])
            ->withCount('encounters')
            ->orderByDesc('outreach_date')
            ->limit(20)
            ->get()
            ->map(function (OutreachSession $s) {
                $teamCount = $s->assignedTeamCount();

                return [
                    'id' => $s->id,
                    'title' => $s->title,
                    'description' => $s->description,
                    'outreach_date' => $s->outreach_date?->toDateString(),
                    'start_time' => $s->start_time,
                    'end_time' => $s->end_time,
                    'location' => $s->location,
                    'landmark' => $s->landmark,
                    'contact_target' => $s->contact_target,
                    'volunteer_target' => $s->volunteer_target,
                    'status' => $s->status,
                    'is_default_public' => (bool) $s->is_default_public,
                    'encounters_count' => (int) $s->encounters_count,
                    'lead_user_name' => $s->leadUser?->name,
                    'engagement_officer_name' => $s->engagementOfficer?->name,
                    'logging_officer_name' => $s->loggingOfficer?->name,
                    'assigned_team_count' => $teamCount,
                    'team_status' => $teamCount < 2 ? 'Staffing Attention Required' : 'Two-Person Team Ready',
                ];
            });

        $contactsQuery = OutreachContact::query()
            ->with([
                'encounters.session:id,title,outreach_date',
                'assignedUser:id,name,email',
                'linkedMember:id,first_name,last_name,email',
                'consentRecords',
            ])
            ->orderByDesc('updated_at');

        $statusFilter = (string) $request->query('status', '');
        $areaFilter = (string) $request->query('area', '');
        $search = trim((string) $request->query('search', ''));

        if ($statusFilter !== '') {
            $contactsQuery->where('status', $statusFilter);
        }
        if ($areaFilter !== '') {
            $contactsQuery->where('area', $areaFilter);
        }
        if ($search !== '') {
            $contactsQuery->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('area', 'like', "%{$search}%");
            });
        }

        $contacts = $contactsQuery->limit(50)->get()->map(fn (OutreachContact $c) => [
            'id' => $c->id,
            'full_name' => $c->full_name ?: 'Unnamed Contact',
            'phone' => $c->phone,
            'email' => $c->email,
            'area' => $c->area,
            'landmark' => $c->landmark,
            'preferred_contact_method' => $c->preferred_contact_method,
            'support_needs' => $c->support_needs,
            'follow_up_consent' => (bool) $c->follow_up_consent,
            'promotional_consent' => (bool) $c->promotional_consent,
            'pastoral_contact_consent' => (bool) $c->pastoral_contact_consent,
            'do_not_contact' => (bool) $c->do_not_contact,
            'status' => $c->status,
            'possible_match_flag' => (bool) $c->possible_match_flag,
            'possible_match_contact_id' => $c->possible_match_contact_id,
            'possible_match_member_id' => $c->possible_match_member_id,
            'linked_member_id' => $c->linked_member_id,
            'linked_member_name' => $c->linkedMember?->full_name,
            'assigned_to' => $c->assigned_to,
            'assigned_user_name' => $c->assignedUser?->name,
            'next_follow_up_at' => $c->next_follow_up_at?->toDateString(),
            'last_contacted_at' => $c->last_contacted_at?->toDateString(),
            'encounters_count' => $c->encounters->count(),
            'encounters' => $c->encounters->map(fn (OutreachEncounter $e) => [
                'id' => $e->id,
                'location' => $e->location,
                'landmark' => $e->landmark,
                'session_title' => $e->session?->title,
                'encountered_at' => $e->encountered_at?->toDateString(),
                'follow_up_required' => (bool) $e->follow_up_required,
                'prayer_requested' => (bool) $e->prayer_requested,
            ]),
        ]);

        $followUps = OutreachFollowUp::query()
            ->with(['contact:id,full_name,phone,email,area,status,do_not_contact', 'assignedToUser:id,name'])
            ->orderBy('due_at')
            ->limit(60)
            ->get()
            ->map(fn (OutreachFollowUp $f) => [
                'id' => $f->id,
                'outreach_contact_id' => $f->outreach_contact_id,
                'contact_name' => $f->contact?->full_name ?: 'Unnamed Contact',
                'contact_phone' => $f->contact?->phone,
                'contact_email' => $f->contact?->email,
                'contact_area' => $f->contact?->area,
                'contact_status' => $f->contact?->status,
                'assigned_to' => $f->assigned_to,
                'assigned_to_name' => $f->assignedToUser?->name,
                'due_at' => $f->due_at?->toDateString(),
                'follow_up_method' => $f->follow_up_method,
                'outcome' => $f->outcome,
                'status' => $f->status,
                'notes' => $f->notes,
                'is_overdue' => $f->isOverdue(),
                'is_due_today' => $f->status !== 'Completed' && $f->due_at !== null && $f->due_at->isToday(),
                'completed_at' => $f->completed_at?->toDateString(),
            ]);

        $canAccessPrayers = $user->canAccessPrayerRequests();
        $prayerRequests = $canAccessPrayers
            ? PrayerRequest::query()
                ->with(['contact:id,full_name,area', 'member:id,first_name,last_name', 'assignedUser:id,name'])
                ->orderByDesc('created_at')
                ->limit(30)
                ->get()
                ->map(fn (PrayerRequest $pr) => [
                    'id' => $pr->id,
                    'requester_name' => $pr->member?->full_name ?? ($pr->contact?->full_name ?: 'Anonymous / Outreach Contact'),
                    'area' => $pr->contact?->area,
                    'request_text' => $pr->request_text,
                    'status' => $pr->status,
                    'restricted' => (bool) $pr->restricted,
                    'assigned_to' => $pr->assigned_to,
                    'assigned_user_name' => $pr->assignedUser?->name,
                    'created_at' => $pr->created_at?->toDateString(),
                    'resolved_at' => $pr->resolved_at?->toDateString(),
                ])
            : collect();

        $eligiblePromotionalCount = OutreachContact::query()
            ->where('promotional_consent', true)
            ->where('do_not_contact', false)
            ->where('status', '!=', 'Do Not Contact')
            ->whereNotNull('normalized_email')
            ->get()
            ->filter(fn (OutreachContact $c) => $c->isEligibleForPromotionalBroadcast())
            ->count();

        $assignableUsers = User::query()
            ->where('status', 'active')
            ->whereIn('role', ['general_admin', 'admin', 'lead_pastor', 'pastor', 'outreach_officer', 'staff'])
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        $totalContactsCount = max(1, $newUniqueContacts);
        $validContactCount = OutreachContact::query()->where(fn ($q) => $q->whereNotNull('normalized_phone')->orWhereNotNull('normalized_email'))->count();
        $duplicateFlaggedCount = OutreachContact::query()->where('possible_match_flag', true)->count();
        $consentCompleteCount = OutreachContact::query()->where(fn ($q) => $q->where('follow_up_consent', true)->orWhere('promotional_consent', true))->count();

        $qualityIndicators = [
            'validContactRate' => $newUniqueContacts > 0 ? round(($validContactCount / $totalContactsCount) * 100, 1) : 0,
            'duplicateRate' => $newUniqueContacts > 0 ? round(($duplicateFlaggedCount / $totalContactsCount) * 100, 1) : 0,
            'consentCompleteRate' => $newUniqueContacts > 0 ? round(($consentCompleteCount / $totalContactsCount) * 100, 1) : 0,
            'conversionRate' => $newUniqueContacts > 0 ? round(($convertedCount / $totalContactsCount) * 100, 1) : 0,
        ];

        return Inertia::render('Outreach/Index', [
            'initialTab' => $requestedTab,
            'publicOutreachUrl' => url('/outreach'),
            'currentUserId' => $user->id,
            'metrics' => [
                'sessionsThisMonth' => $sessionsThisMonth,
                'contactsReached' => $contactsReached,
                'newUniqueContacts' => $newUniqueContacts,
                'followUpsRequired' => $followUpsRequired,
                'followUpsCompleted' => $followUpsCompleted,
                'overdueFollowUps' => $overdueFollowUps,
                'visitedPetra' => $visitedPetra,
                'connected' => $connectedCount,
                'convertedToMember' => $convertedCount,
            ],
            'qualityIndicators' => $qualityIndicators,
            'funnel' => [
                ['stage' => 'Contacts Reached', 'count' => max($contactsReached, $newUniqueContacts)],
                ['stage' => 'Followed Up', 'count' => $followedUpCount],
                ['stage' => 'Visited Petra', 'count' => $visitedPetra],
                ['stage' => 'Connected', 'count' => $connectedCount],
                ['stage' => 'Converted to Member', 'count' => $convertedCount],
            ],
            'contactsByArea' => $contactsByArea,
            'sessions' => $sessions,
            'contacts' => $contacts,
            'followUps' => $followUps,
            'canAccessPrayers' => $canAccessPrayers,
            'prayerRequests' => $prayerRequests,
            'eligiblePromotionalCount' => $eligiblePromotionalCount,
            'assignableUsers' => $assignableUsers,
            'contactStatuses' => OutreachContact::STATUSES,
            'sessionStatuses' => OutreachSession::STATUSES,
            'filters' => [
                'status' => $statusFilter,
                'area' => $areaFilter,
                'search' => $search,
            ],
        ]);
    }

    public function sessions(Request $request): Response
    {
        return $this->index($request, 'sessions');
    }

    public function contacts(Request $request): Response
    {
        return $this->index($request, 'contacts');
    }

    public function followUps(Request $request): Response
    {
        return $this->index($request, 'followups');
    }

    public function showContact(Request $request, OutreachContact $outreachContact): Response
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessOutreach(), 403);

        $outreachContact->load([
            'encounters.session:id,title,outreach_date',
            'encounters.capturedByUser:id,name',
            'followUps.assignedToUser:id,name',
            'followUps.assignedByUser:id,name',
            'consentRecords',
            'assignedUser:id,name,email',
            'linkedMember:id,first_name,last_name,email,phone',
        ]);

        $canAccessPrayers = $user->canAccessPrayerRequests();
        $prayers = $canAccessPrayers
            ? $outreachContact->prayerRequests()->with('assignedUser:id,name')->latest()->get()->map(fn (PrayerRequest $pr) => [
                'id' => $pr->id,
                'request_text' => $pr->request_text,
                'status' => $pr->status,
                'restricted' => (bool) $pr->restricted,
                'assigned_to' => $pr->assigned_to,
                'assigned_user_name' => $pr->assignedUser?->name,
                'created_at' => $pr->created_at?->toDateString(),
                'resolved_at' => $pr->resolved_at?->toDateString(),
            ])
            : [];

        $hasPrayerRequestIndicator = $outreachContact->prayerRequests()->exists()
            || $outreachContact->encounters->contains(fn (OutreachEncounter $e) => (bool) $e->prayer_requested);

        $possibleMatchContact = $outreachContact->possible_match_contact_id
            ? OutreachContact::select('id', 'full_name', 'phone', 'email', 'area', 'status')->find($outreachContact->possible_match_contact_id)
            : null;

        $possibleMatchMember = $outreachContact->possible_match_member_id
            ? Member::select('id', 'first_name', 'last_name', 'email', 'phone')->find($outreachContact->possible_match_member_id)
            : null;

        $assignableUsers = User::query()
            ->where('status', 'active')
            ->whereIn('role', ['admin', 'pastor', 'staff'])
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        $sessions = OutreachSession::query()
            ->orderByDesc('outreach_date')
            ->limit(25)
            ->get(['id', 'title', 'outreach_date', 'location']);

        $members = Member::query()
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->limit(100)
            ->get(['id', 'first_name', 'last_name', 'email', 'phone'])
            ->map(fn (Member $m) => [
                'id' => $m->id,
                'full_name' => $m->full_name,
                'email' => $m->email,
                'phone' => $m->phone,
            ]);

        return Inertia::render('Outreach/ShowContact', [
            'contact' => [
                'id' => $outreachContact->id,
                'full_name' => $outreachContact->full_name ?: 'Unnamed Contact',
                'phone' => $outreachContact->phone,
                'normalized_phone' => $outreachContact->normalized_phone,
                'email' => $outreachContact->email,
                'normalized_email' => $outreachContact->normalized_email,
                'area' => $outreachContact->area,
                'landmark' => $outreachContact->landmark,
                'preferred_contact_method' => $outreachContact->preferred_contact_method,
                'support_needs' => $outreachContact->support_needs,
                'follow_up_consent' => (bool) $outreachContact->follow_up_consent,
                'promotional_consent' => (bool) $outreachContact->promotional_consent,
                'pastoral_contact_consent' => (bool) $outreachContact->pastoral_contact_consent,
                'do_not_contact' => (bool) $outreachContact->do_not_contact,
                'source' => $outreachContact->source,
                'status' => $outreachContact->status,
                'possible_match_flag' => (bool) $outreachContact->possible_match_flag,
                'possible_match_contact' => $possibleMatchContact,
                'possible_match_member' => $possibleMatchMember ? [
                    'id' => $possibleMatchMember->id,
                    'full_name' => $possibleMatchMember->full_name,
                    'email' => $possibleMatchMember->email,
                    'phone' => $possibleMatchMember->phone,
                ] : null,
                'linked_member_id' => $outreachContact->linked_member_id,
                'linked_member_name' => $outreachContact->linkedMember?->full_name,
                'assigned_to' => $outreachContact->assigned_to,
                'assigned_user_name' => $outreachContact->assignedUser?->name,
                'next_follow_up_at' => $outreachContact->next_follow_up_at?->toDateString(),
                'last_contacted_at' => $outreachContact->last_contacted_at?->toDateString(),
                'converted_at' => $outreachContact->converted_at?->toDateString(),
                'created_at' => $outreachContact->created_at?->toDateString(),
                'has_prayer_indicator' => $hasPrayerRequestIndicator,
                'encounters' => $outreachContact->encounters->map(fn (OutreachEncounter $e) => [
                    'id' => $e->id,
                    'location' => $e->location,
                    'landmark' => $e->landmark,
                    'session_title' => $e->session?->title,
                    'captured_by_name' => $e->capturedByUser?->name ?: 'Public Form',
                    'notes' => $e->notes,
                    'follow_up_required' => (bool) $e->follow_up_required,
                    'prayer_requested' => (bool) $e->prayer_requested,
                    'encountered_at' => $e->encountered_at?->toDateString(),
                ]),
                'followUps' => $outreachContact->followUps->map(fn (OutreachFollowUp $f) => [
                    'id' => $f->id,
                    'assigned_to_name' => $f->assignedToUser?->name ?: 'Unassigned',
                    'assigned_by_name' => $f->assignedByUser?->name,
                    'due_at' => $f->due_at?->toDateString(),
                    'follow_up_method' => $f->follow_up_method,
                    'outcome' => $f->outcome,
                    'status' => $f->status,
                    'notes' => $f->notes,
                    'is_overdue' => $f->isOverdue(),
                    'completed_at' => $f->completed_at?->toDateString(),
                ]),
                'consentRecords' => $outreachContact->consentRecords->map(fn (ConsentRecord $cr) => [
                    'id' => $cr->id,
                    'purpose' => $cr->purpose,
                    'granted' => (bool) $cr->granted,
                    'notice_version' => $cr->notice_version,
                    'source' => $cr->source,
                    'captured_at' => $cr->captured_at?->toDateTimeString(),
                    'withdrawn_at' => $cr->withdrawn_at?->toDateTimeString(),
                ]),
            ],
            'canAccessPrayers' => $canAccessPrayers,
            'prayerRequests' => $prayers,
            'assignableUsers' => $assignableUsers,
            'sessions' => $sessions,
            'members' => $members,
            'contactStatuses' => OutreachContact::STATUSES,
        ]);
    }

    public function storeSession(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canManageOutreach(), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'outreach_date' => ['required', 'date'],
            'start_time' => ['nullable', 'string', 'max:16'],
            'end_time' => ['nullable', 'string', 'max:16'],
            'location' => ['required', 'string', 'max:180'],
            'landmark' => ['nullable', 'string', 'max:190'],
            'contact_target' => ['nullable', 'integer', 'min:1'],
            'volunteer_target' => ['nullable', 'integer', 'min:1'],
            'status' => ['required', Rule::in(OutreachSession::STATUSES)],
            'is_default_public' => ['nullable', 'boolean'],
            'lead_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'engagement_officer_id' => ['nullable', 'integer', 'exists:users,id'],
            'logging_officer_id' => ['nullable', 'integer', 'exists:users,id'],
            'assigned_officer_ids' => ['nullable', 'array'],
            'assigned_officer_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $isDefault = $request->boolean('is_default_public');
        if ($isDefault) {
            OutreachSession::query()->update(['is_default_public' => false]);
        }

        $session = OutreachSession::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'outreach_date' => $validated['outreach_date'],
            'start_time' => $validated['start_time'] ?? null,
            'end_time' => $validated['end_time'] ?? null,
            'location' => $validated['location'],
            'landmark' => $validated['landmark'] ?? null,
            'contact_target' => $validated['contact_target'] ?? null,
            'volunteer_target' => $validated['volunteer_target'] ?? null,
            'status' => $validated['status'],
            'is_default_public' => $isDefault,
            'created_by' => $user->id,
            'lead_user_id' => $validated['lead_user_id'] ?? null,
            'engagement_officer_id' => $validated['engagement_officer_id'] ?? null,
            'logging_officer_id' => $validated['logging_officer_id'] ?? null,
            'assigned_officer_ids' => $validated['assigned_officer_ids'] ?? [],
        ]);

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'outreach_session_scheduled',
            'auditable_type' => OutreachSession::class,
            'auditable_id' => (string) $session->id,
            'old_values' => null,
            'new_values' => [
                'title' => $session->title,
                'outreach_date' => $session->outreach_date?->toDateString(),
                'location' => $session->location,
                'status' => $session->status,
                'assigned_team_count' => $session->assignedTeamCount(),
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($session->status !== 'Cancelled') {
            $this->notifyAssignedOfficers($session, $user->id, $request);
        }

        return back()->with('success', 'Outreach session created.');
    }

    public function fieldCapture(Request $request): Response
    {
        abort_unless((bool) config('features.outreach', true), 404);
        $user = $request->user();
        abort_unless($user && ($user->hasPermission('capture_outreach_contacts') || $user->canManageOutreach()), 403);

        $activeSession = OutreachSession::query()
            ->whereIn('status', ['Active', 'Scheduled'])
            ->orderByDesc('is_default_public')
            ->orderByDesc('outreach_date')
            ->first();

        $sessions = OutreachSession::query()
            ->whereIn('status', ['Active', 'Scheduled'])
            ->orderByDesc('outreach_date')
            ->limit(15)
            ->get()
            ->map(fn (OutreachSession $s) => [
                'id' => $s->id,
                'title' => $s->title,
                'location' => $s->location,
                'outreach_date' => $s->outreach_date?->toDateString(),
                'assigned_team_count' => $s->assignedTeamCount(),
                'team_warning' => $s->assignedTeamCount() < 2 ? 'Staffing Attention Required (Recommended: 2 or more officers)' : null,
            ]);

        return Inertia::render('Outreach/FieldCapture', [
            'activeSession' => $activeSession ? [
                'id' => $activeSession->id,
                'title' => $activeSession->title,
                'location' => $activeSession->location,
                'outreach_date' => $activeSession->outreach_date?->toDateString(),
                'assigned_team_count' => $activeSession->assignedTeamCount(),
                'team_warning' => $activeSession->assignedTeamCount() < 2 ? 'Staffing Attention Required (Recommended: 2 or more officers)' : null,
            ] : null,
            'sessions' => $sessions,
            'collectorName' => $user->name,
        ]);
    }

    public function storeFieldCapture(Request $request): RedirectResponse
    {
        abort_unless((bool) config('features.outreach', true), 404);
        $user = $request->user();
        abort_unless($user && ($user->hasPermission('capture_outreach_contacts') || $user->canManageOutreach()), 403);

        // Strictly ignore any browser-supplied captured_by; always use authenticated user
        $validated = $request->validate([
            'outreach_session_id' => ['nullable', 'uuid', 'exists:outreach_sessions,id'],
            'full_name' => ['nullable', 'string', 'max:180'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'area' => ['required', 'string', 'max:120'],
            'landmark' => ['nullable', 'string', 'max:190'],
            'preferred_contact_method' => ['nullable', 'string', 'max:40'],
            'follow_up_consent' => ['required', 'boolean'],
            'pastoral_contact_consent' => ['required', 'boolean'],
            'promotional_consent' => ['required', 'boolean'],
            'prayer_requested' => ['nullable', 'boolean'],
            'support_needs' => ['nullable', 'string', 'max:2000'],
            'encounter_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (
            empty(trim((string) ($validated['full_name'] ?? '')))
            && empty(trim((string) ($validated['phone'] ?? '')))
            && empty(trim((string) ($validated['email'] ?? '')))
        ) {
            return back()->withErrors([
                'full_name' => 'Please provide at least a name, phone number, or email address.',
            ])->withInput();
        }

        $normalizedPhone = OutreachContact::normalizePhone($validated['phone'] ?? null);
        $normalizedEmail = OutreachContact::normalizeEmail($validated['email'] ?? null);

        $possibleContactMatch = ($normalizedPhone || $normalizedEmail)
            ? OutreachContact::query()->where(function ($q) use ($normalizedPhone, $normalizedEmail) {
                if ($normalizedPhone) {
                    $q->orWhere('normalized_phone', $normalizedPhone);
                }
                if ($normalizedEmail) {
                    $q->orWhere('normalized_email', $normalizedEmail);
                }
            })->latest()->first()
            : null;

        $possibleMemberMatch = ($normalizedPhone || $normalizedEmail)
            ? Member::query()->where(function ($q) use ($normalizedPhone, $normalizedEmail, $validated) {
                if ($normalizedEmail) {
                    $q->orWhereRaw('LOWER(email) = ?', [$normalizedEmail]);
                }
                if ($normalizedPhone && ! empty($validated['phone'])) {
                    $q->orWhere('phone', $validated['phone'])->orWhere('phone', $normalizedPhone);
                }
            })->first()
            : null;

        $session = ! empty($validated['outreach_session_id'])
            ? OutreachSession::find($validated['outreach_session_id'])
            : OutreachSession::query()->whereIn('status', ['Active', 'Scheduled'])->orderByDesc('is_default_public')->orderByDesc('outreach_date')->first();

        $followUpConsent = (bool) $validated['follow_up_consent'];
        $pastoralConsent = (bool) $validated['pastoral_contact_consent'];
        $promoConsent = (bool) $validated['promotional_consent'];
        $hasMatch = $possibleContactMatch !== null || $possibleMemberMatch !== null;

        $contact = OutreachContact::create([
            'full_name' => $validated['full_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'normalized_phone' => $normalizedPhone,
            'email' => $validated['email'] ?? null,
            'normalized_email' => $normalizedEmail,
            'area' => $validated['area'],
            'landmark' => $validated['landmark'] ?? null,
            'preferred_contact_method' => $validated['preferred_contact_method'] ?? 'Phone / Call',
            'support_needs' => $validated['support_needs'] ?? null,
            'follow_up_consent' => $followUpConsent,
            'promotional_consent' => $promoConsent,
            'pastoral_contact_consent' => $pastoralConsent,
            'do_not_contact' => false,
            'source' => 'field_capture',
            'status' => $followUpConsent ? 'Follow-up Required' : 'New',
            'possible_match_flag' => $hasMatch,
            'possible_match_contact_id' => $possibleContactMatch?->id,
            'possible_match_member_id' => $possibleMemberMatch?->id,
            'next_follow_up_at' => $followUpConsent ? now()->addDay() : null,
        ]);

        OutreachEncounter::create([
            'outreach_contact_id' => $contact->id,
            'outreach_session_id' => $session?->id,
            'location' => $validated['area'],
            'landmark' => $validated['landmark'] ?? null,
            'captured_by' => $user->id,
            'notes' => $validated['encounter_notes'] ?? ($validated['support_needs'] ?? null),
            'follow_up_required' => $followUpConsent,
            'prayer_requested' => $request->boolean('prayer_requested') || $pastoralConsent,
            'encountered_at' => now(),
        ]);

        if ($followUpConsent) {
            OutreachFollowUp::create([
                'outreach_contact_id' => $contact->id,
                'assigned_by' => $user->id,
                'assigned_to' => $user->id,
                'assigned_at' => now(),
                'due_at' => now()->addDay(),
                'next_follow_up_at' => now()->addDay(),
                'follow_up_method' => $validated['preferred_contact_method'] ?? 'Call',
                'status' => 'Pending',
                'notes' => 'Captured during field outreach.',
            ]);
        }

        foreach ([
            ConsentRecord::PURPOSE_FOLLOW_UP => $followUpConsent,
            ConsentRecord::PURPOSE_PROMOTIONAL => $promoConsent,
            ConsentRecord::PURPOSE_PASTORAL => $pastoralConsent,
        ] as $purpose => $granted) {
            ConsentRecord::create([
                'outreach_contact_id' => $contact->id,
                'purpose' => $purpose,
                'granted' => $granted,
                'notice_version' => 'v2-petra',
                'source' => 'officer_field_capture',
                'captured_at' => now(),
            ]);
        }

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'field_contact_captured',
            'auditable_type' => OutreachContact::class,
            'auditable_id' => (string) $contact->id,
            'old_values' => null,
            'new_values' => [
                'outreach_session_id' => $session?->id,
                'captured_by' => $user->id,
                'area' => $contact->area,
                'possible_match_flag' => $hasMatch,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $msg = $hasMatch
            ? 'Contact captured! Note: A possible duplicate match was flagged for review.'
            : 'Contact captured and linked to active outreach session.';

        return back()->with('success', $msg);
    }

    protected function notifyAssignedOfficers(OutreachSession $session, int $actorId, Request $request): void
    {
        $ids = is_array($session->assigned_officer_ids) ? $session->assigned_officer_ids : [];
        if ($session->lead_user_id) {
            $ids[] = $session->lead_user_id;
        }
        if ($session->engagement_officer_id) {
            $ids[] = $session->engagement_officer_id;
        }
        if ($session->logging_officer_id) {
            $ids[] = $session->logging_officer_id;
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if ($ids === []) {
            return;
        }

        $officers = User::query()->whereIn('id', $ids)->where('status', 'active')->get();
        foreach ($officers as $officer) {
            $roleLabel = $officer->id === $session->lead_user_id
                ? 'Session Lead'
                : ($officer->id === $session->engagement_officer_id
                    ? 'Engagement Officer'
                    : ($officer->id === $session->logging_officer_id ? 'Logging Officer' : 'Outreach Officer'));

            try {
                Notification::route('mail', $officer->email)
                    ->notify(new OutreachSessionScheduledNotification($session, $roleLabel, false));

                AuditLog::query()->create([
                    'user_id' => $actorId,
                    'event' => 'outreach_session_notification_sent',
                    'auditable_type' => OutreachSession::class,
                    'auditable_id' => (string) $session->id,
                    'old_values' => null,
                    'new_values' => ['notified_user_id' => $officer->id, 'role' => $roleLabel],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            } catch (Throwable) {
                // Continue batch safely
            }
        }
    }

    public function updateSession(Request $request, OutreachSession $session): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canManageOutreach(), 403);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'outreach_date' => ['sometimes', 'required', 'date'],
            'location' => ['sometimes', 'required', 'string', 'max:180'],
            'contact_target' => ['nullable', 'integer', 'min:1'],
            'volunteer_target' => ['nullable', 'integer', 'min:1'],
            'status' => ['required', Rule::in(OutreachSession::STATUSES)],
            'is_default_public' => ['nullable', 'boolean'],
        ]);

        $oldStatus = $session->status;
        if ($request->has('is_default_public') && $request->boolean('is_default_public')) {
            OutreachSession::query()->where('id', '!=', $session->id)->update(['is_default_public' => false]);
        }

        $session->update([
            'title' => $validated['title'] ?? $session->title,
            'description' => array_key_exists('description', $validated) ? $validated['description'] : $session->description,
            'outreach_date' => $validated['outreach_date'] ?? $session->outreach_date,
            'location' => $validated['location'] ?? $session->location,
            'contact_target' => array_key_exists('contact_target', $validated) ? $validated['contact_target'] : $session->contact_target,
            'volunteer_target' => array_key_exists('volunteer_target', $validated) ? $validated['volunteer_target'] : $session->volunteer_target,
            'status' => $validated['status'],
            'is_default_public' => $request->has('is_default_public') ? $request->boolean('is_default_public') : $session->is_default_public,
        ]);

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'outreach_session_updated',
            'auditable_type' => OutreachSession::class,
            'auditable_id' => (string) $session->id,
            'old_values' => ['status' => $oldStatus],
            'new_values' => [
                'title' => $session->title,
                'status' => $session->status,
                'is_default_public' => $session->is_default_public,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Outreach session updated.');
    }

    public function duplicateSession(Request $request, OutreachSession $session): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canManageOutreach(), 403);

        $nextDate = ($session->outreach_date ?? now())->copy()->addWeek();

        $cloned = OutreachSession::create([
            'title' => $session->title,
            'description' => $session->description,
            'outreach_date' => $nextDate->toDateString(),
            'start_time' => $session->start_time,
            'end_time' => $session->end_time,
            'location' => $session->location,
            'contact_target' => $session->contact_target,
            'volunteer_target' => $session->volunteer_target,
            'status' => 'Scheduled',
            'is_default_public' => false,
            'created_by' => $user->id,
        ]);

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'outreach_session_created',
            'auditable_type' => OutreachSession::class,
            'auditable_id' => (string) $cloned->id,
            'old_values' => ['source_session_id' => $session->id],
            'new_values' => [
                'title' => $cloned->title,
                'outreach_date' => $cloned->outreach_date?->toDateString(),
                'status' => $cloned->status,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Routine outreach session duplicated for '.$nextDate->toDateString().'.');
    }

    public function storeEncounter(Request $request, OutreachContact $contact): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canManageOutreach(), 403);

        $validated = $request->validate([
            'outreach_session_id' => ['nullable', 'uuid', 'exists:outreach_sessions,id'],
            'location' => ['required', 'string', 'max:180'],
            'landmark' => ['nullable', 'string', 'max:190'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'follow_up_required' => ['required', 'boolean'],
            'prayer_requested' => ['required', 'boolean'],
            'encountered_at' => ['nullable', 'date'],
        ]);

        OutreachEncounter::create([
            'outreach_contact_id' => $contact->id,
            'outreach_session_id' => $validated['outreach_session_id'] ?? null,
            'location' => $validated['location'],
            'landmark' => $validated['landmark'] ?? null,
            'captured_by' => $user->id,
            'notes' => $validated['notes'] ?? null,
            'follow_up_required' => (bool) $validated['follow_up_required'],
            'prayer_requested' => (bool) $validated['prayer_requested'],
            'encountered_at' => ! empty($validated['encountered_at']) ? $validated['encountered_at'] : now(),
        ]);

        if ($validated['follow_up_required'] && ! $contact->do_not_contact) {
            $contact->update([
                'status' => $contact->status === 'New' ? 'Follow-up Required' : $contact->status,
                'next_follow_up_at' => $contact->next_follow_up_at ?: now()->addDay(),
            ]);
        }

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'outreach_contact_updated',
            'auditable_type' => OutreachContact::class,
            'auditable_id' => (string) $contact->id,
            'old_values' => null,
            'new_values' => [
                'action' => 'encounter_attached',
                'location' => $validated['location'],
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Outreach encounter recorded on existing contact history.');
    }

    public function linkContact(Request $request, OutreachContact $contact): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canManageOutreach(), 403);

        $validated = $request->validate([
            'target_contact_id' => ['nullable', 'uuid', 'exists:outreach_contacts,id'],
            'target_member_id' => ['nullable', 'uuid', 'exists:members,id'],
            'dismiss_match' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('dismiss_match')) {
            $contact->update([
                'possible_match_flag' => false,
                'possible_match_contact_id' => null,
                'possible_match_member_id' => null,
            ]);

            AuditLog::query()->create([
                'user_id' => $user->id,
                'event' => 'outreach_contact_updated',
                'auditable_type' => OutreachContact::class,
                'auditable_id' => (string) $contact->id,
                'old_values' => ['possible_match_flag' => true],
                'new_values' => ['possible_match_flag' => false, 'resolution' => 'kept_as_separate_person'],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return back()->with('success', 'Kept as a separate outreach contact.');
        }

        if (! empty($validated['target_contact_id']) && $validated['target_contact_id'] !== $contact->id) {
            $targetContact = OutreachContact::findOrFail($validated['target_contact_id']);
            OutreachEncounter::where('outreach_contact_id', $contact->id)
                ->update(['outreach_contact_id' => $targetContact->id]);
            OutreachFollowUp::where('outreach_contact_id', $contact->id)
                ->update(['outreach_contact_id' => $targetContact->id]);

            $contact->update(['possible_match_flag' => false]);

            AuditLog::query()->create([
                'user_id' => $user->id,
                'event' => 'outreach_contact_linked',
                'auditable_type' => OutreachContact::class,
                'auditable_id' => (string) $contact->id,
                'old_values' => null,
                'new_values' => [
                    'linked_to_contact_id' => $targetContact->id,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return back()->with('success', 'Encounters and follow-ups linked to existing outreach contact.');
        }

        if (! empty($validated['target_member_id'])) {
            $member = Member::findOrFail($validated['target_member_id']);
            $contact->update([
                'linked_member_id' => $member->id,
                'possible_match_flag' => false,
                'status' => 'Converted to Member',
                'converted_at' => $contact->converted_at ?: now(),
            ]);

            AuditLog::query()->create([
                'user_id' => $user->id,
                'event' => 'outreach_contact_linked',
                'auditable_type' => OutreachContact::class,
                'auditable_id' => (string) $contact->id,
                'old_values' => null,
                'new_values' => [
                    'linked_member_id' => $member->id,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return back()->with('success', 'Outreach contact linked to existing member record.');
        }

        return back()->withErrors(['link' => 'Select a valid contact or member to link.']);
    }

    public function assignFollowUp(Request $request, OutreachContact $contact): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canManageOutreach(), 403);

        if ($contact->do_not_contact || $contact->status === 'Do Not Contact') {
            return back()->withErrors(['contact' => 'This contact has requested Do Not Contact and cannot be assigned for follow-up.']);
        }

        $validated = $request->validate([
            'assigned_to' => ['required', 'integer', 'exists:users,id'],
            'due_at' => ['required', 'date'],
            'follow_up_method' => ['nullable', Rule::in(OutreachFollowUp::METHODS)],
            'notes' => ['nullable', 'string', 'max:1500'],
        ]);

        $followUp = OutreachFollowUp::create([
            'outreach_contact_id' => $contact->id,
            'assigned_by' => $user->id,
            'assigned_to' => $validated['assigned_to'],
            'assigned_at' => now(),
            'due_at' => $validated['due_at'],
            'next_follow_up_at' => $validated['due_at'],
            'follow_up_method' => $validated['follow_up_method'] ?? 'Call',
            'status' => 'Pending',
            'notes' => $validated['notes'] ?? null,
        ]);

        $contact->update([
            'assigned_to' => $validated['assigned_to'],
            'next_follow_up_at' => $validated['due_at'],
            'status' => $contact->status === 'New' ? 'Follow-up Required' : $contact->status,
        ]);

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'follow_up_assigned',
            'auditable_type' => OutreachFollowUp::class,
            'auditable_id' => (string) $followUp->id,
            'old_values' => null,
            'new_values' => [
                'outreach_contact_id' => $contact->id,
                'assigned_to' => (int) $validated['assigned_to'],
                'due_at' => $validated['due_at'],
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Follow-up assigned.');
    }

    public function updateStatus(Request $request, OutreachContact $contact): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canManageOutreach(), 403);

        $validated = $request->validate([
            'status' => ['required', Rule::in(OutreachContact::STATUSES)],
            'outcome' => ['nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:1500'],
            'next_follow_up_at' => ['nullable', 'date'],
        ]);

        $oldStatus = $contact->status;
        $newStatus = $validated['status'];
        $isDoNotContact = $newStatus === 'Do Not Contact';

        $contact->update([
            'status' => $newStatus,
            'do_not_contact' => $isDoNotContact ? true : $contact->do_not_contact,
            'promotional_consent' => $isDoNotContact ? false : $contact->promotional_consent,
            'follow_up_consent' => $isDoNotContact ? false : $contact->follow_up_consent,
            'last_contacted_at' => in_array($newStatus, ['Contacted', 'Visited Petra', 'Connected'], true) ? now() : $contact->last_contacted_at,
            'next_follow_up_at' => $isDoNotContact ? null : ($validated['next_follow_up_at'] ?? $contact->next_follow_up_at),
        ]);

        if ($isDoNotContact) {
            ConsentRecord::where('outreach_contact_id', $contact->id)
                ->whereNull('withdrawn_at')
                ->update(['granted' => false, 'withdrawn_at' => now()]);

            OutreachFollowUp::where('outreach_contact_id', $contact->id)
                ->whereIn('status', ['Pending', 'In Progress'])
                ->update(['status' => 'Cancelled', 'outcome' => 'Do Not Contact requested']);

            AuditLog::query()->create([
                'user_id' => $user->id,
                'event' => 'promotional_consent_withdrawn',
                'auditable_type' => OutreachContact::class,
                'auditable_id' => (string) $contact->id,
                'old_values' => ['status' => $oldStatus],
                'new_values' => ['status' => 'Do Not Contact', 'do_not_contact' => true],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        } else {
            $activeFollowUp = OutreachFollowUp::where('outreach_contact_id', $contact->id)
                ->whereIn('status', ['Pending', 'In Progress'])
                ->latest()
                ->first();

            if ($activeFollowUp && in_array($newStatus, ['Contacted', 'Visited Petra', 'Connected', 'Converted to Member'], true)) {
                $activeFollowUp->update([
                    'status' => 'Completed',
                    'last_contacted_at' => now(),
                    'completed_at' => now(),
                    'outcome' => $validated['outcome'] ?? $newStatus,
                    'notes' => $validated['notes'] ?? $activeFollowUp->notes,
                ]);

                AuditLog::query()->create([
                    'user_id' => $user->id,
                    'event' => 'follow_up_completed',
                    'auditable_type' => OutreachFollowUp::class,
                    'auditable_id' => (string) $activeFollowUp->id,
                    'old_values' => ['status' => 'Pending'],
                    'new_values' => [
                        'status' => 'Completed',
                        'outcome' => $activeFollowUp->outcome,
                    ],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            }
        }

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'outreach_contact_updated',
            'auditable_type' => OutreachContact::class,
            'auditable_id' => (string) $contact->id,
            'old_values' => ['status' => $oldStatus],
            'new_values' => ['status' => $newStatus],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Outreach contact status updated.');
    }

    public function updateConsent(Request $request, OutreachContact $contact): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canManageOutreach(), 403);

        $validated = $request->validate([
            'purpose' => ['required', Rule::in(ConsentRecord::PURPOSES)],
            'granted' => ['required', 'boolean'],
        ]);

        $granted = (bool) $validated['granted'];
        $purpose = $validated['purpose'];

        ConsentRecord::create([
            'outreach_contact_id' => $contact->id,
            'purpose' => $purpose,
            'granted' => $granted,
            'notice_version' => 'v2-petra',
            'source' => 'staff_verified_update',
            'captured_at' => now(),
            'withdrawn_at' => $granted ? null : now(),
        ]);

        if ($purpose === ConsentRecord::PURPOSE_PROMOTIONAL) {
            $contact->update(['promotional_consent' => $granted]);

            AuditLog::query()->create([
                'user_id' => $user->id,
                'event' => $granted ? 'promotional_consent_granted' : 'promotional_consent_withdrawn',
                'auditable_type' => OutreachContact::class,
                'auditable_id' => (string) $contact->id,
                'old_values' => null,
                'new_values' => [
                    'purpose' => $purpose,
                    'granted' => $granted,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        } elseif ($purpose === ConsentRecord::PURPOSE_FOLLOW_UP) {
            $contact->update(['follow_up_consent' => $granted]);
        } elseif ($purpose === ConsentRecord::PURPOSE_PASTORAL) {
            $contact->update(['pastoral_contact_consent' => $granted]);
        }

        return back()->with('success', 'Consent record updated.');
    }

    public function convertToMember(Request $request, OutreachContact $contact): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canManageOutreach(), 403);

        $validated = $request->validate([
            'confirmed' => ['required', 'accepted'],
            'existing_member_id' => ['nullable', 'uuid', 'exists:members,id'],
        ]);

        if ($contact->linked_member_id) {
            return back()->with('success', 'Contact is already linked to a member profile.');
        }

        // Check for existing Member by explicit ID or strong normalized email/phone match
        $existingMember = null;
        if (! empty($validated['existing_member_id'])) {
            $existingMember = Member::find($validated['existing_member_id']);
        } else {
            $normEmail = $contact->normalized_email;
            $normPhone = $contact->normalized_phone;

            if ($normEmail || $normPhone) {
                $existingMember = Member::query()
                    ->where(function ($q) use ($normEmail, $normPhone, $contact) {
                        if ($normEmail) {
                            $q->orWhereRaw('LOWER(email) = ?', [$normEmail]);
                        }
                        if ($normPhone && $contact->phone) {
                            $q->orWhere('phone', $contact->phone)
                                ->orWhere('phone', $normPhone);
                        }
                    })
                    ->first();
            }
        }

        if ($existingMember) {
            $member = $existingMember;
            $createdNew = false;
        } else {
            $parts = preg_split('/\s+/', trim((string) ($contact->full_name ?: 'Outreach Member')), 2) ?: [];
            $firstName = $parts[0] ?? 'Outreach';
            $lastName = $parts[1] ?? 'Member';

            // Do not automatically transfer sensitive Outreach notes into unrestricted Member notes
            $member = Member::create([
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $contact->email,
                'phone' => $contact->phone,
                'address' => $contact->landmark ? "{$contact->area} ({$contact->landmark})" : $contact->area,
                'city' => $contact->area,
                'status' => 'new',
                'role' => 'member',
                'join_date' => now()->toDateString(),
            ]);
            $createdNew = true;
        }

        $contact->update([
            'linked_member_id' => $member->id,
            'status' => 'Converted to Member',
            'possible_match_flag' => false,
            'converted_at' => now(),
        ]);

        ConsentRecord::where('outreach_contact_id', $contact->id)
            ->whereNull('member_id')
            ->update(['member_id' => $member->id]);

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'outreach_contact_converted_to_member',
            'auditable_type' => OutreachContact::class,
            'auditable_id' => (string) $contact->id,
            'old_values' => null,
            'new_values' => [
                'linked_member_id' => $member->id,
                'created_new_member' => $createdNew,
                'status' => 'Converted to Member',
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', $createdNew ? 'Outreach contact converted to a new Member profile.' : 'Outreach contact linked to existing Member profile.');
    }

    public function assignPrayerRequest(Request $request, PrayerRequest $prayerRequest): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessPrayerRequests(), 403);

        $validated = $request->validate([
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'status' => ['required', Rule::in(PrayerRequest::STATUSES)],
        ]);

        $prayerRequest->update([
            'assigned_to' => $validated['assigned_to'] ?? null,
            'status' => $validated['status'],
            'resolved_at' => $validated['status'] === 'Resolved' ? now() : $prayerRequest->resolved_at,
        ]);

        // Audit without placing prayer request text into audit metadata
        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'prayer_request_assigned',
            'auditable_type' => PrayerRequest::class,
            'auditable_id' => (string) $prayerRequest->id,
            'old_values' => null,
            'new_values' => [
                'assigned_to' => $prayerRequest->assigned_to,
                'status' => $prayerRequest->status,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Prayer request assignment updated.');
    }

    public function sendPromotionalCampaign(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canManageOutreach(), 403);

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:180'],
            'message' => ['required', 'string', 'max:4000'],
        ]);

        $eligibleContacts = OutreachContact::query()
            ->where('promotional_consent', true)
            ->where('do_not_contact', false)
            ->where('status', '!=', 'Do Not Contact')
            ->whereNotNull('normalized_email')
            ->limit(50)
            ->get()
            ->filter(fn (OutreachContact $c) => $c->isEligibleForPromotionalBroadcast());

        $sentCount = 0;
        foreach ($eligibleContacts as $contact) {
            try {
                Mail::raw($validated['message'], function ($mail) use ($contact, $validated) {
                    $mail->to($contact->normalized_email, $contact->full_name ?: 'Friend of Petra')
                        ->subject($validated['subject']);
                });
                $sentCount++;
            } catch (Throwable) {
                // Continue batch safely
            }
        }

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'campaign_initiated',
            'auditable_type' => OutreachContact::class,
            'auditable_id' => 'promotional_broadcast',
            'old_values' => null,
            'new_values' => [
                'recipient_count' => $eligibleContacts->count(),
                'delivered_count' => $sentCount,
                'channel' => 'email',
                'initiated_by' => $user->id,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', "Promotional email broadcast processed for {$eligibleContacts->count()} consented recipient(s).");
    }
}
