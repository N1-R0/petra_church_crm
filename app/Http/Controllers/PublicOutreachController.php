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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicOutreachController extends Controller
{
    public function show(): Response
    {
        $activeSession = $this->resolveActiveSession();

        return Inertia::render('Public/Outreach', [
            'activeSession' => $activeSession ? [
                'id' => $activeSession->id,
                'title' => $activeSession->title,
                'location' => $activeSession->location,
                'outreach_date' => $activeSession->outreach_date?->toDateString(),
            ] : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['nullable', 'string', 'max:180'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'area' => ['required', 'string', 'max:120'],
            'landmark' => ['nullable', 'string', 'max:190'],
            'preferred_contact_method' => ['nullable', 'string', 'max:40'],
            'support_needs' => ['nullable', 'string', 'max:2000'],
            'prayer_request_details' => ['nullable', 'string', 'max:2000'],
            'follow_up_consent' => ['required', 'boolean'],
            'pastoral_contact_consent' => ['required', 'boolean'],
            'promotional_consent' => ['required', 'boolean'],
            'privacy_acknowledged' => ['required', 'accepted'],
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

        // Strong identifier duplicate detection (never merge on name alone)
        $possibleContactMatch = null;
        if ($normalizedPhone || $normalizedEmail) {
            $possibleContactMatch = OutreachContact::query()
                ->where(function ($q) use ($normalizedPhone, $normalizedEmail) {
                    if ($normalizedPhone) {
                        $q->orWhere('normalized_phone', $normalizedPhone);
                    }
                    if ($normalizedEmail) {
                        $q->orWhere('normalized_email', $normalizedEmail);
                    }
                })
                ->latest()
                ->first();
        }

        $possibleMemberMatch = null;
        if ($normalizedPhone || $normalizedEmail) {
            $possibleMemberMatch = Member::query()
                ->where(function ($q) use ($normalizedPhone, $normalizedEmail, $validated) {
                    if ($normalizedEmail) {
                        $q->orWhereRaw('LOWER(email) = ?', [$normalizedEmail]);
                    }
                    if ($normalizedPhone && ! empty($validated['phone'])) {
                        $q->orWhere('phone', $validated['phone'])
                            ->orWhere('phone', $normalizedPhone);
                    }
                })
                ->first();
        }

        $followUpConsent = (bool) $validated['follow_up_consent'];
        $pastoralConsent = (bool) $validated['pastoral_contact_consent'];
        $promoConsent = (bool) $validated['promotional_consent'];
        $hasPrayerDetails = ! empty(trim((string) ($validated['prayer_request_details'] ?? '')));

        $activeSession = $this->resolveActiveSession();

        $contact = OutreachContact::create([
            'full_name' => $validated['full_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'normalized_phone' => $normalizedPhone,
            'email' => $validated['email'] ?? null,
            'normalized_email' => $normalizedEmail,
            'area' => $validated['area'],
            'landmark' => $validated['landmark'] ?? null,
            'preferred_contact_method' => $validated['preferred_contact_method'] ?? null,
            'support_needs' => $validated['support_needs'] ?? null,
            'follow_up_consent' => $followUpConsent,
            'promotional_consent' => $promoConsent,
            'pastoral_contact_consent' => $pastoralConsent,
            'do_not_contact' => false,
            'source' => 'public_link',
            'status' => $followUpConsent ? 'Follow-up Required' : 'New',
            'possible_match_flag' => $possibleContactMatch !== null || $possibleMemberMatch !== null,
            'possible_match_contact_id' => $possibleContactMatch?->id,
            'possible_match_member_id' => $possibleMemberMatch?->id,
            'next_follow_up_at' => $followUpConsent ? now()->addDay() : null,
        ]);

        OutreachEncounter::create([
            'outreach_contact_id' => $contact->id,
            'outreach_session_id' => $activeSession?->id,
            'location' => $validated['area'],
            'landmark' => $validated['landmark'] ?? null,
            'captured_by' => $request->user()?->id,
            'notes' => $validated['support_needs'] ?? null,
            'follow_up_required' => $followUpConsent,
            'prayer_requested' => $pastoralConsent || $hasPrayerDetails,
            'encountered_at' => now(),
        ]);

        if ($followUpConsent) {
            OutreachFollowUp::create([
                'outreach_contact_id' => $contact->id,
                'due_at' => now()->addDay(),
                'next_follow_up_at' => now()->addDay(),
                'follow_up_method' => ($validated['preferred_contact_method'] ?? null) ?: 'Call',
                'status' => 'Pending',
                'notes' => 'Initial outreach follow-up requested via public connect form.',
            ]);
        }

        $now = now();
        $consents = [
            ConsentRecord::PURPOSE_FOLLOW_UP => $followUpConsent,
            ConsentRecord::PURPOSE_PROMOTIONAL => $promoConsent,
            ConsentRecord::PURPOSE_PASTORAL => $pastoralConsent,
        ];

        foreach ($consents as $purpose => $granted) {
            ConsentRecord::create([
                'outreach_contact_id' => $contact->id,
                'purpose' => $purpose,
                'granted' => $granted,
                'notice_version' => 'v2-petra',
                'source' => 'public_outreach_form',
                'captured_at' => $now,
            ]);
        }

        AuditLog::query()->create([
            'user_id' => $request->user()?->id,
            'event' => 'outreach_contact_created',
            'auditable_type' => OutreachContact::class,
            'auditable_id' => (string) $contact->id,
            'old_values' => null,
            'new_values' => [
                'area' => $contact->area,
                'source' => 'public_link',
                'follow_up_consent' => $followUpConsent,
                'promotional_consent' => $promoConsent,
                'pastoral_contact_consent' => $pastoralConsent,
                'possible_match_flag' => $contact->possible_match_flag,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($possibleContactMatch !== null || $possibleMemberMatch !== null) {
            AuditLog::query()->create([
                'user_id' => $request->user()?->id,
                'event' => 'outreach_duplicate_match_flagged',
                'auditable_type' => OutreachContact::class,
                'auditable_id' => (string) $contact->id,
                'old_values' => null,
                'new_values' => [
                    'possible_match_contact_id' => $possibleContactMatch?->id,
                    'possible_match_member_id' => $possibleMemberMatch?->id,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        if ($promoConsent) {
            AuditLog::query()->create([
                'user_id' => $request->user()?->id,
                'event' => 'promotional_consent_granted',
                'auditable_type' => OutreachContact::class,
                'auditable_id' => (string) $contact->id,
                'old_values' => null,
                'new_values' => [
                    'purpose' => ConsentRecord::PURPOSE_PROMOTIONAL,
                    'granted' => true,
                    'source' => 'public_outreach_form',
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        if ($hasPrayerDetails || $pastoralConsent) {
            $prayer = PrayerRequest::create([
                'outreach_contact_id' => $contact->id,
                'request_text' => $hasPrayerDetails
                    ? $validated['prayer_request_details']
                    : 'Pastoral/prayer team contact requested via outreach form.',
                'status' => 'Open',
                'restricted' => true,
            ]);

            AuditLog::query()->create([
                'user_id' => $request->user()?->id,
                'event' => 'prayer_request_created',
                'auditable_type' => PrayerRequest::class,
                'auditable_id' => (string) $prayer->id,
                'old_values' => null,
                'new_values' => [
                    'outreach_contact_id' => $contact->id,
                    'status' => 'Open',
                    'restricted' => true,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        return back()->with('success', 'Thank you for connecting with Petra. Your preferences have been saved.');
    }

    protected function resolveActiveSession(): ?OutreachSession
    {
        return OutreachSession::query()
            ->whereIn('status', ['Active', 'Scheduled'])
            ->orderByDesc('is_default_public')
            ->orderByDesc('outreach_date')
            ->first();
    }
}
