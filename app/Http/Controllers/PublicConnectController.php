<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PrayerRequest;
use App\Models\Testimony;
use App\Models\User;
use App\Notifications\NewPrayerRequestNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class PublicConnectController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $request->user();
        $member = $user?->member;

        return Inertia::render('Public/Connect', [
            'prefillMember' => $member ? [
                'full_name' => $member->full_name,
                'phone' => $member->phone,
                'email' => $member->email,
                'area' => $member->city ?: $member->address,
            ] : null,
            'isAuthenticatedMember' => $member !== null,
            'prayerCategories' => PrayerRequest::CATEGORIES,
            'testimonyCategories' => Testimony::CATEGORIES,
            'confidentialityLevels' => PrayerRequest::CONFIDENTIALITY_LEVELS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $type = (string) $request->input('submission_type', 'prayer');

        if ($type === 'testimony') {
            abort_unless((bool) config('features.testimonies', true), 404);

            return $this->storeTestimony($request);
        }

        abort_unless((bool) config('features.prayer', true), 404);

        return $this->storePrayerOrFollowUp($request, $type);
    }

    protected function storePrayerOrFollowUp(Request $request, string $type): RedirectResponse
    {
        $user = $request->user();
        $member = $user?->member; // Derived strictly from authenticated session; arbitrary member_id ignored

        $validated = $request->validate([
            'guest_name' => [$member ? 'nullable' : 'required', 'string', 'max:180'],
            'guest_phone' => [$member ? 'nullable' : 'required', 'string', 'max:40'],
            'guest_email' => ['nullable', 'email', 'max:190'],
            'area' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:80'],
            'confidentiality_level' => ['nullable', Rule::in(PrayerRequest::CONFIDENTIALITY_LEVELS)],
            'request_text' => ['required', 'string', 'max:3000'],
            'contact_requested' => ['required', 'boolean'],
            'preferred_contact_method' => ['nullable', 'string', 'max:40'],
            'privacy_acknowledged' => ['required', 'accepted'],
        ]);

        $contactRequested = (bool) $validated['contact_requested'] || $type === 'pastoral_followup';
        $confidentiality = $validated['confidentiality_level'] ?? 'Pastoral Restricted';

        $prayer = PrayerRequest::create([
            'member_id' => $member?->id,
            'guest_name' => $member ? $member->full_name : ($validated['guest_name'] ?? null),
            'guest_phone' => $member ? (($validated['guest_phone'] ?? null) ?: $member->phone) : ($validated['guest_phone'] ?? null),
            'guest_email' => $member ? (($validated['guest_email'] ?? null) ?: $member->email) : ($validated['guest_email'] ?? null),
            'area' => $validated['area'] ?? ($member?->city ?? null),
            'request_text' => $validated['request_text'],
            'category' => $validated['category'] ?? ($type === 'pastoral_followup' ? 'Pastoral Follow-Up' : 'Other'),
            'confidentiality_level' => $confidentiality,
            'contact_requested' => $contactRequested,
            'preferred_contact_method' => $validated['preferred_contact_method'] ?? 'Phone / Call',
            'status' => $contactRequested ? 'Follow-Up Required' : 'New',
            'submitted_source' => $member ? 'member_portal_connect' : 'connect_public',
            'restricted' => true,
            'submitted_at' => now(),
        ]);

        // Safe audit log: NEVER include prayer request text
        AuditLog::query()->create([
            'user_id' => $user?->id,
            'event' => 'prayer_request_created',
            'auditable_type' => PrayerRequest::class,
            'auditable_id' => (string) $prayer->id,
            'old_values' => null,
            'new_values' => [
                'reference' => $prayer->referenceCode(),
                'confidentiality_level' => $confidentiality,
                'contact_requested' => $contactRequested,
                'submitted_source' => $prayer->submitted_source,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        // Notify Lead Pastor, Pastors, and Secretariat safely (no prayer text in email)
        $recipients = User::query()
            ->where('status', 'active')
            ->whereIn('role', ['lead_pastor', 'pastor', 'secretariat'])
            ->get();

        foreach ($recipients as $recipient) {
            try {
                Notification::route('mail', $recipient->email)
                    ->notify(new NewPrayerRequestNotification($prayer));
            } catch (Throwable) {
                // Do not fail submission on transient SMTP failure
            }
        }

        return back()->with('success', 'Your request has been received safely. Reference: '.$prayer->referenceCode().'.');
    }

    protected function storeTestimony(Request $request): RedirectResponse
    {
        $user = $request->user();
        $member = $user?->member; // Derived strictly from authenticated session

        $validated = $request->validate([
            'guest_name' => [$member ? 'nullable' : 'required', 'string', 'max:180'],
            'guest_phone' => ['nullable', 'string', 'max:40'],
            'guest_email' => ['nullable', 'email', 'max:190'],
            'category' => ['nullable', 'string', 'max:80'],
            'occurred_at' => ['nullable', 'date', 'before_or_equal:today'],
            'testimony_text' => ['required', 'string', 'max:4000'],
            'publication_consent' => ['required', 'boolean'],
            'contact_consent' => ['required', 'boolean'],
            'privacy_acknowledged' => ['required', 'accepted'],
        ]);

        $testimony = Testimony::create([
            'member_id' => $member?->id,
            'guest_name' => $member ? $member->full_name : ($validated['guest_name'] ?? null),
            'guest_phone' => $member ? (($validated['guest_phone'] ?? null) ?: $member->phone) : ($validated['guest_phone'] ?? null),
            'guest_email' => $member ? (($validated['guest_email'] ?? null) ?: $member->email) : ($validated['guest_email'] ?? null),
            'testimony_text' => $validated['testimony_text'],
            'category' => $validated['category'] ?? 'Other',
            'occurred_at' => $validated['occurred_at'] ?? null,
            'submitted_source' => $member ? 'member_portal_connect' : 'connect_public',
            'publication_consent' => (bool) $validated['publication_consent'],
            'contact_consent' => (bool) $validated['contact_consent'],
            'status' => 'Submitted', // Never auto-published
        ]);

        AuditLog::query()->create([
            'user_id' => $user?->id,
            'event' => 'testimony_submitted',
            'auditable_type' => Testimony::class,
            'auditable_id' => (string) $testimony->id,
            'old_values' => null,
            'new_values' => [
                'reference' => $testimony->referenceCode(),
                'category' => $testimony->category,
                'publication_consent' => $testimony->publication_consent,
                'status' => 'Submitted',
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Thank you for sharing your testimony with Petra. Reference: '.$testimony->referenceCode().'.');
    }
}
