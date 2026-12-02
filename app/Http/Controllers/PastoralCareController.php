<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PrayerRequest;
use App\Models\Testimony;
use App\Models\User;
use App\Notifications\NewPrayerRequestNotification;
use App\Services\SimplePdfBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PastoralCareController extends Controller
{
    public function prayers(Request $request, string $scope = 'inbox'): Response
    {
        abort_unless((bool) config('features.prayer', true), 404);
        $user = $request->user();
        abort_unless($user && $user->canAccessPrayerInbox(), 403);

        $canSeeRestrictedText = $user->hasPermission('view_restricted_prayer_details');

        $query = PrayerRequest::query()
            ->with(['member:id,first_name,last_name', 'contact:id,full_name,area', 'assignedUser:id,name,role'])
            ->when($scope === 'assigned', fn ($q) => $q->where('assigned_to', $user->id))
            ->when($scope === 'followups', fn ($q) => $q->where(function ($sub) {
                $sub->where('contact_requested', true)
                    ->orWhereIn('status', ['Follow-Up Required', 'Assigned'])
                    ->orWhereNotNull('follow_up_due_at');
            }))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = trim((string) $request->query('search'));
                $q->where(function ($sub) use ($s) {
                    $sub->where('guest_name', 'like', "%{$s}%")
                        ->orWhere('area', 'like', "%{$s}%")
                        ->orWhere('category', 'like', "%{$s}%");
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->query('category')))
            ->when($request->filled('confidentiality'), fn ($q) => $q->where('confidentiality_level', $request->query('confidentiality')))
            ->when($request->filled('source_type'), function ($q) use ($request) {
                if ($request->query('source_type') === 'member') {
                    $q->whereNotNull('member_id');
                } elseif ($request->query('source_type') === 'guest') {
                    $q->whereNull('member_id');
                }
            })
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('created_at', '>=', $request->query('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('created_at', '<=', $request->query('date_to')))
            ->orderByDesc('created_at');

        $items = $query->limit(80)->get()->map(function (PrayerRequest $pr) use ($canSeeRestrictedText) {
            $isRestrictedLevel = in_array($pr->confidentiality_level, ['Pastoral Restricted', 'Prayer Team Restricted'], true) || $pr->restricted;
            $textVisible = $canSeeRestrictedText || ! $isRestrictedLevel;

            return [
                'id' => $pr->id,
                'reference' => $pr->referenceCode(),
                'requester_name' => $pr->requesterDisplayName(),
                'requester_type' => $pr->member_id ? 'Member' : 'Guest',
                'phone' => $pr->guest_phone,
                'email' => $pr->guest_email,
                'area' => $pr->area ?: $pr->contact?->area,
                'category' => $pr->category ?: 'Other',
                'confidentiality_level' => $pr->confidentiality_level ?: 'Pastoral Restricted',
                'request_text' => $textVisible ? $pr->request_text : 'Restricted Prayer Request',
                'is_redacted' => ! $textVisible,
                'pastoral_notes' => $canSeeRestrictedText ? $pr->pastoral_notes : null,
                'contact_requested' => (bool) $pr->contact_requested,
                'preferred_contact_method' => $pr->preferred_contact_method,
                'status' => $pr->status,
                'assigned_to' => $pr->assigned_to,
                'assigned_user_name' => $pr->assignedUser?->name,
                'follow_up_due_at' => $pr->follow_up_due_at?->toDateString(),
                'follow_up_method' => $pr->follow_up_method,
                'follow_up_outcome' => $pr->follow_up_outcome,
                'submitted_at' => ($pr->submitted_at ?? $pr->created_at)?->toDateString(),
                'acknowledged_at' => $pr->acknowledged_at?->toDateString(),
                'followed_up_at' => $pr->followed_up_at?->toDateString(),
                'resolved_at' => $pr->resolved_at?->toDateString(),
            ];
        });

        $pastoralUsers = User::query()
            ->where('status', 'active')
            ->whereIn('role', ['lead_pastor', 'pastor', 'secretariat'])
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        return Inertia::render('Pastoral/PrayerInbox', [
            'scope' => $scope,
            'prayers' => $items,
            'pastoralUsers' => $pastoralUsers,
            'canSeeRestrictedText' => $canSeeRestrictedText,
            'canAssign' => $user->hasPermission('assign_prayer_requests'),
            'canUpdate' => $user->hasPermission('update_prayer_requests'),
            'canExport' => $user->hasPermission('export_prayer_requests'),
            'statuses' => PrayerRequest::ACTIVE_STATUSES,
            'categories' => PrayerRequest::CATEGORIES,
            'confidentialityLevels' => PrayerRequest::CONFIDENTIALITY_LEVELS,
            'filters' => $request->only('search', 'status', 'category', 'confidentiality', 'source_type', 'date_from', 'date_to'),
        ]);
    }

    public function assignedToMe(Request $request): Response
    {
        return $this->prayers($request, 'assigned');
    }

    public function followUpsDue(Request $request): Response
    {
        return $this->prayers($request, 'followups');
    }

    public function updatePrayer(Request $request, PrayerRequest $prayerRequest): RedirectResponse
    {
        abort_unless((bool) config('features.prayer', true), 404);
        $user = $request->user();
        abort_unless(
            $user && ($user->hasPermission('update_prayer_requests') || $user->hasPermission('assign_prayer_requests')),
            403
        );

        $validated = $request->validate([
            'action' => ['nullable', Rule::in(['acknowledge', 'assign', 'schedule_followup', 'complete_followup', 'resolve', 'close', 'update'])],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'status' => ['nullable', Rule::in(PrayerRequest::STATUSES)],
            'pastoral_notes' => ['nullable', 'string', 'max:2500'],
            'follow_up_due_at' => ['nullable', 'date'],
            'follow_up_method' => ['nullable', 'string', 'max:40'],
            'follow_up_outcome' => ['nullable', 'string', 'max:160'],
        ]);

        $action = $validated['action'] ?? 'update';
        $updates = [];
        $event = 'prayer_request_assigned';

        if (array_key_exists('assigned_to', $validated)) {
            abort_unless($user->hasPermission('assign_prayer_requests'), 403);
            $updates['assigned_to'] = $validated['assigned_to'];
            if (! isset($validated['status']) && in_array($prayerRequest->status, ['New', 'Open'], true)) {
                $updates['status'] = 'Assigned';
            }
        }

        if ($action === 'acknowledge') {
            $updates['status'] = 'Acknowledged';
            $updates['acknowledged_at'] = now();
            $event = 'prayer_request_acknowledged';
        } elseif ($action === 'schedule_followup') {
            $updates['status'] = 'Follow-Up Required';
            $updates['follow_up_due_at'] = $validated['follow_up_due_at'] ?? now()->addDay();
            $updates['follow_up_method'] = $validated['follow_up_method'] ?? 'Phone / Call';
            $event = 'prayer_follow_up_scheduled';
        } elseif ($action === 'complete_followup') {
            $updates['status'] = 'Followed Up';
            $updates['followed_up_at'] = now();
            $updates['follow_up_outcome'] = $validated['follow_up_outcome'] ?? 'Completed';
            $event = 'prayer_follow_up_completed';
        } elseif ($action === 'resolve') {
            $updates['status'] = 'Resolved';
            $updates['resolved_at'] = now();
            $event = 'prayer_request_resolved';
        } elseif ($action === 'close') {
            $updates['status'] = 'Closed';
            $updates['resolved_at'] = $prayerRequest->resolved_at ?: now();
            $event = 'prayer_request_resolved';
        }

        if (! empty($validated['status'])) {
            $updates['status'] = $validated['status'];
            if ($validated['status'] === 'Resolved' && ! isset($updates['resolved_at'])) {
                $updates['resolved_at'] = now();
                $event = 'prayer_request_resolved';
            }
        }

        if ($user->hasPermission('view_restricted_prayer_details') && array_key_exists('pastoral_notes', $validated)) {
            $updates['pastoral_notes'] = $validated['pastoral_notes'];
        }

        $prayerRequest->update($updates);

        if (! empty($updates['assigned_to'])) {
            $assignee = User::find($updates['assigned_to']);
            if ($assignee && $assignee->isActive()) {
                try {
                    Notification::route('mail', $assignee->email)
                        ->notify(new NewPrayerRequestNotification($prayerRequest));
                } catch (Throwable) {
                    // Continue safely
                }
            }
        }

        // Never place prayer request text or pastoral notes into AuditLog
        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => $event,
            'auditable_type' => PrayerRequest::class,
            'auditable_id' => (string) $prayerRequest->id,
            'old_values' => null,
            'new_values' => [
                'reference' => $prayerRequest->referenceCode(),
                'status' => $prayerRequest->status,
                'assigned_to' => $prayerRequest->assigned_to,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Prayer request updated.');
    }

    public function exportPrayers(Request $request): StreamedResponse|HttpResponse
    {
        abort_unless((bool) config('features.prayer', true), 404);
        $user = $request->user();
        abort_unless($user && $user->hasPermission('export_prayer_requests'), 403);

        $format = strtolower((string) $request->query('format', 'csv'));
        $mode = (string) $request->query('mode', 'prayer_session'); // prayer_session (privacy-aware) or operational
        $canSeeRestrictedText = $user->hasPermission('view_restricted_prayer_details');

        $prayers = PrayerRequest::query()
            ->with(['member:id,first_name', 'contact:id,full_name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->query('category')))
            ->when($request->filled('confidentiality'), fn ($q) => $q->where('confidentiality_level', $request->query('confidentiality')))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('created_at', '>=', $request->query('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('created_at', '<=', $request->query('date_to')))
            ->orderByDesc('created_at')
            ->limit(250)
            ->get();

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'prayer_export_generated',
            'auditable_type' => PrayerRequest::class,
            'auditable_id' => 'export',
            'old_values' => null,
            'new_values' => [
                'format' => $format,
                'mode' => $mode,
                'record_count' => $prayers->count(),
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $rows = $prayers->map(function (PrayerRequest $pr) use ($canSeeRestrictedText, $mode) {
            $firstName = $pr->member?->first_name
                ?: ($pr->guest_name ? explode(' ', trim($pr->guest_name))[0] : 'Anonymous');

            $isRestrictedLevel = in_array($pr->confidentiality_level, ['Pastoral Restricted', 'Prayer Team Restricted'], true) || $pr->restricted;
            $text = ($canSeeRestrictedText || ! $isRestrictedLevel || $pr->confidentiality_level === 'Anonymous for Prayer Session')
                ? $pr->request_text
                : 'Restricted Prayer Request';

            if ($mode === 'prayer_session') {
                return [
                    'reference_number' => $pr->referenceCode(),
                    'prayer_category' => $pr->category ?: 'General',
                    'prayer_text' => $text,
                    'date' => ($pr->submitted_at ?? $pr->created_at)?->toDateString(),
                    'requester_label' => $pr->confidentiality_level === 'Anonymous for Prayer Session' ? 'Anonymous' : $firstName,
                ];
            }

            return [
                'reference_number' => $pr->referenceCode(),
                'prayer_category' => $pr->category ?: 'General',
                'confidentiality_level' => $pr->confidentiality_level ?: 'Pastoral Restricted',
                'status' => $pr->status,
                'prayer_text' => $text,
                'date' => ($pr->submitted_at ?? $pr->created_at)?->toDateString(),
                'requester_label' => $firstName,
            ];
        });

        if ($format === 'pdf') {
            $lines = $rows->map(fn ($r) => "{$r['reference_number']} | {$r['date']} | {$r['prayer_category']} | {$r['requester_label']}: {$r['prayer_text']}")->all();
            if ($lines === []) {
                $lines = ['No matching prayer requests found for the selected filters.'];
            }
            $pdf = SimplePdfBuilder::build(
                'PRAYER SESSION EXPORT',
                'Generated '.now()->toDateTimeString().' · Privacy-Aware Mode (Contact details & pastoral notes excluded)',
                $lines
            );

            return response($pdf, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="petra-prayer-requests-'.now()->format('Ymd').'.pdf"',
            ]);
        }

        $headers = array_keys($rows->first() ?? [
            'reference_number' => '',
            'prayer_category' => '',
            'prayer_text' => '',
            'date' => '',
            'requester_label' => '',
        ]);

        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, array_values($row));
            }
            fclose($out);
        }, 'petra-prayer-requests-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function testimonies(Request $request): Response
    {
        abort_unless((bool) config('features.testimonies', true), 404);
        $user = $request->user();
        abort_unless($user && $user->canAccessTestimonies(), 403);

        $testimonies = Testimony::query()
            ->with(['member:id,first_name,last_name', 'reviewer:id,name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->query('category')))
            ->orderByDesc('created_at')
            ->limit(80)
            ->get()
            ->map(fn (Testimony $t) => [
                'id' => $t->id,
                'reference' => $t->referenceCode(),
                'requester_name' => $t->requesterDisplayName(),
                'requester_type' => $t->member_id ? 'Member' : 'Guest',
                'category' => $t->category ?: 'Other',
                'testimony_text' => $t->testimony_text,
                'redacted_text' => $t->redacted_text,
                'publication_consent' => (bool) $t->publication_consent,
                'contact_consent' => (bool) $t->contact_consent,
                'status' => $t->status,
                'review_notes' => $t->review_notes,
                'reviewer_name' => $t->reviewer?->name,
                'occurred_at' => $t->occurred_at?->toDateString(),
                'reviewed_at' => $t->reviewed_at?->toDateString(),
                'published_at' => $t->published_at?->toDateString(),
                'created_at' => $t->created_at?->toDateString(),
            ]);

        return Inertia::render('Pastoral/Testimonies', [
            'testimonies' => $testimonies,
            'canReview' => $user->hasPermission('review_testimonies'),
            'canExport' => $user->hasPermission('export_testimonies'),
            'statuses' => Testimony::STATUSES,
            'categories' => Testimony::CATEGORIES,
            'filters' => $request->only('status', 'category'),
        ]);
    }

    public function reviewTestimony(Request $request, Testimony $testimony): RedirectResponse
    {
        abort_unless((bool) config('features.testimonies', true), 404);
        $user = $request->user();
        abort_unless($user && $user->hasPermission('review_testimonies'), 403);

        $validated = $request->validate([
            'status' => ['required', Rule::in(Testimony::STATUSES)],
            'redacted_text' => ['nullable', 'string', 'max:4000'],
            'review_notes' => ['nullable', 'string', 'max:1500'],
        ]);

        if ($validated['status'] === 'Published' && ! $testimony->publication_consent) {
            return back()->withErrors(['status' => 'Testimony cannot be published without explicit publication consent.']);
        }

        $testimony->update([
            'status' => $validated['status'],
            'redacted_text' => $validated['redacted_text'] ?? $testimony->redacted_text,
            'review_notes' => $validated['review_notes'] ?? $testimony->review_notes,
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
            'published_at' => $validated['status'] === 'Published' ? now() : $testimony->published_at,
        ]);

        $event = match ($validated['status']) {
            'Approved' => 'testimony_approved',
            'Declined' => 'testimony_declined',
            'Published' => 'testimony_published',
            default => 'testimony_reviewed',
        };

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => $event,
            'auditable_type' => Testimony::class,
            'auditable_id' => (string) $testimony->id,
            'old_values' => null,
            'new_values' => [
                'reference' => $testimony->referenceCode(),
                'status' => $testimony->status,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Testimony review status updated.');
    }

    public function exportTestimonies(Request $request): StreamedResponse|HttpResponse
    {
        abort_unless((bool) config('features.testimonies', true), 404);
        $user = $request->user();
        abort_unless($user && $user->hasPermission('export_testimonies'), 403);

        $format = strtolower((string) $request->query('format', 'csv'));

        $testimonies = Testimony::query()
            ->with('member:id,first_name')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->query('category')))
            ->orderByDesc('created_at')
            ->limit(250)
            ->get();

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'testimony_exported',
            'auditable_type' => Testimony::class,
            'auditable_id' => 'export',
            'old_values' => null,
            'new_values' => [
                'format' => $format,
                'record_count' => $testimonies->count(),
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $rows = $testimonies->map(fn (Testimony $t) => [
            'reference' => $t->referenceCode(),
            'category' => $t->category ?: 'Other',
            'status' => $t->status,
            'publication_consent' => $t->publication_consent ? 'Yes' : 'No',
            'text' => $t->redacted_text ?: $t->testimony_text,
            'date' => $t->created_at?->toDateString(),
        ]);

        if ($format === 'pdf') {
            $lines = $rows->map(fn ($r) => "{$r['reference']} | {$r['date']} | {$r['category']} | {$r['status']} | {$r['text']}")->all();
            if ($lines === []) {
                $lines = ['No matching testimonies found for the selected filters.'];
            }
            $pdf = SimplePdfBuilder::build(
                'TESTIMONIES EXPORT',
                'Generated '.now()->toDateTimeString().' · Contact details excluded',
                $lines
            );

            return response($pdf, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="petra-testimonies-'.now()->format('Ymd').'.pdf"',
            ]);
        }

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['reference', 'category', 'status', 'publication_consent', 'text', 'date']);
            foreach ($rows as $row) {
                fputcsv($out, array_values($row));
            }
            fclose($out);
        }, 'petra-testimonies-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }
}
