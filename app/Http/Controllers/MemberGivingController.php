<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ContributionDispute;
use App\Models\ContributionType;
use App\Models\DevotionSession;
use App\Models\Donation;
use App\Models\Member;
use App\Models\Notification as InAppNotification;
use App\Models\OutreachSession;
use App\Models\Pledge;
use App\Models\PrivacyRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MemberGivingController extends Controller
{
    public function portal(Request $request): Response
    {
        $user = $request->user();
        $member = $this->resolveAuthenticatedMember($user);

        $givingEnabled = (bool) config('features.giving');
        $now = now();

        $recentAttendance = $member
            ? $member->attendanceRecords()->latest('attendance_date')->limit(8)->get(['id', 'event_type', 'attendance_date', 'status'])
            : collect();

        $verifiedThisYear = ($givingEnabled && $member)
            ? round((float) $member->contributions()->settled()->whereYear('donation_date', $now->year)->sum('amount'), 2)
            : 0.0;

        $awaitingVerification = ($givingEnabled && $member)
            ? round((float) $member->contributions()->pendingVerification()->sum('amount'), 2)
            : 0.0;

        $recentContributions = ($givingEnabled && $member)
            ? $member->contributions()
                ->latest('donation_date')
                ->limit(6)
                ->get()
                ->map(fn (Donation $d) => $this->serializeMemberContribution($d))
            : collect();

        $activePledges = ($givingEnabled && $member)
            ? $member->pledges()
                ->whereIn('status', ['Active', 'Overdue', 'Fulfilled'])
                ->orderByDesc('created_at')
                ->limit(6)
                ->get()
            : collect();

        $notifications = InAppNotification::query()
            ->where('recipient_user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(15)
            ->get();

        $upcomingEvents = DevotionSession::query()
            ->where('session_date', '>=', today())
            ->orderBy('session_date')
            ->limit(4)
            ->get(['id', 'name', 'session_date', 'start_time', 'end_time', 'location', 'status']);

        $upcomingOutreachSessions = OutreachSession::query()
            ->whereIn('status', ['Active', 'Scheduled'])
            ->where('outreach_date', '>=', today())
            ->orderBy('outreach_date')
            ->limit(4)
            ->get(['id', 'title', 'outreach_date', 'start_time', 'end_time', 'location', 'status']);

        $privacyRequests = PrivacyRequest::query()
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $profileFields = $member ? [
            $member->first_name,
            $member->last_name,
            $member->email,
            $member->phone,
            $member->address,
            $member->city,
            $member->emergency_contact_name,
            $member->emergency_contact_phone,
        ] : [];
        $completionPercent = $member ? (int) round((count(array_filter($profileFields)) / max(1, count($profileFields))) * 100) : 0;

        return Inertia::render('MemberPortal/Overview', [
            'member' => $member ? [
                'id' => $member->id,
                'full_name' => $member->full_name,
                'first_name' => $member->first_name,
                'last_name' => $member->last_name,
                'email' => $member->email,
                'phone' => $member->phone,
                'address' => $member->address,
                'city' => $member->city,
                'state' => $member->state,
                'postal_code' => $member->postal_code,
                'emergency_contact_name' => $member->emergency_contact_name,
                'emergency_contact_phone' => $member->emergency_contact_phone,
                'join_date' => $member->join_date?->toDateString(),
                'status' => $member->status,
                'photo_url' => $member->photo_url ?? $member->passport_photo,
                'initials' => $member->initials,
            ] : null,
            'completionPercent' => $completionPercent,
            'givingEnabled' => $givingEnabled,
            'givingSummary' => [
                'verifiedThisYear' => $verifiedThisYear,
                'awaitingVerification' => $awaitingVerification,
            ],
            'recentAttendance' => $recentAttendance,
            'recentContributions' => $recentContributions,
            'activePledges' => $activePledges,
            'notifications' => $notifications,
            'upcomingEvents' => $upcomingEvents,
            'upcomingOutreachSessions' => $upcomingOutreachSessions,
            'privacyRequests' => $privacyRequests,
            'communicationPreferences' => $user->resolvedCommunicationPreferences(),
            'privacyNoticeAcknowledgedAt' => $user->privacy_acknowledged_at?->toISOString(),
        ]);
    }

    public function index(Request $request): Response
    {
        abort_unless((bool) config('features.giving'), 404);

        $user = $request->user();
        abort_unless($user && $user->hasGivingPermission('view_own_giving'), 403);

        $member = $this->resolveAuthenticatedMember($user);
        abort_unless($member !== null, 403, 'Your account is not linked to a member profile.');

        $now = now();
        $year = (int) $request->input('year', $now->year);
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $typeFilter = $request->input('contribution_type');
        $statusFilter = $request->input('status');

        $baseQuery = Donation::query()->where('member_id', $member->id);

        $totalGivingThisYear = (float) (clone $baseQuery)
            ->settled()
            ->whereYear('donation_date', $now->year)
            ->sum('amount');

        $totalGivingThisMonth = (float) (clone $baseQuery)
            ->settled()
            ->whereBetween('donation_date', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->sum('amount');

        $verifiedCount = (clone $baseQuery)->settled()->count();
        $pendingAmount = (float) (clone $baseQuery)->pendingVerification()->sum('amount');
        $latestContributionDate = (clone $baseQuery)->settled()->latest('donation_date')->value('donation_date');

        $byType = (clone $baseQuery)
            ->settled()
            ->whereYear('donation_date', $year)
            ->get()
            ->groupBy(fn (Donation $d) => $d->resolvedType())
            ->map(fn ($items, $type) => [
                'label' => $type,
                'value' => round((float) $items->sum('amount'), 2),
                'count' => $items->count(),
            ])
            ->values();

        $months = collect(range(1, 12))->map(fn (int $m) => Carbon::create($year, $m, 1)->startOfMonth());
        $monthlyChart = $months->map(fn (Carbon $month) => [
            'label' => $month->format('M'),
            'value' => round((float) (clone $baseQuery)
                ->settled()
                ->whereBetween('donation_date', [$month, $month->copy()->endOfMonth()])
                ->sum('amount'), 2),
        ]);

        $filteredQuery = (clone $baseQuery)
            ->when($year && ! $dateFrom && ! $dateTo, fn ($q) => $q->whereYear('donation_date', $year))
            ->when($dateFrom, fn ($q) => $q->whereDate('donation_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('donation_date', '<=', $dateTo))
            ->when($typeFilter, fn ($q) => $q->where(fn ($sub) => $sub->where('contribution_type', $typeFilter)->orWhere('fund', $typeFilter)))
            ->when($statusFilter, function ($q, $status) {
                $normalized = strtolower($status);
                if ($normalized === 'verified') {
                    $q->settled();
                } elseif (in_array($normalized, ['pending', 'self reported', 'pending verification'], true)) {
                    $q->pendingVerification();
                } elseif ($normalized === 'disputed') {
                    $q->whereIn('status', ['Disputed', 'disputed']);
                } elseif ($normalized === 'reversed') {
                    $q->whereIn('status', ['Reversed', 'reversed', 'refunded']);
                } elseif ($normalized === 'cancelled') {
                    $q->whereIn('status', ['Cancelled', 'cancelled', 'failed']);
                }
            });

        $contributions = $filteredQuery
            ->orderByDesc('donation_date')
            ->orderByDesc('created_at')
            ->paginate(15)
            ->through(fn (Donation $d) => $this->serializeMemberContribution($d))
            ->withQueryString();

        $pledges = $member->pledges()
            ->orderByDesc('created_at')
            ->get();

        $services = DevotionSession::query()
            ->orderByDesc('session_date')
            ->limit(20)
            ->get(['id', 'name', 'session_date']);

        $disputes = $member->contributionDisputes()
            ->orderByDesc('created_at')
            ->limit(20)
            ->get()
            ->map(fn (ContributionDispute $dispute) => [
                'id' => $dispute->id,
                'contribution_id' => $dispute->contribution_id,
                'request_type' => $dispute->request_type,
                'description' => $dispute->description,
                'supporting_reference' => $dispute->supporting_reference,
                'status' => $dispute->status,
                'resolution_summary' => $dispute->resolution_summary,
                'created_at' => $dispute->created_at?->toISOString(),
                'resolved_at' => $dispute->resolved_at?->toISOString(),
            ]);

        return Inertia::render('Giving/MyGiving', [
            'member' => [
                'id' => $member->id,
                'full_name' => $member->full_name,
                'email' => $member->email,
            ],
            'summary' => [
                'totalGivingThisYear' => round($totalGivingThisYear, 2),
                'totalGivingThisMonth' => round($totalGivingThisMonth, 2),
                'verifiedCount' => $verifiedCount,
                'pendingAmount' => round($pendingAmount, 2),
                'latestContributionDate' => $latestContributionDate ? Carbon::parse($latestContributionDate)->toDateString() : null,
            ],
            'byType' => $byType,
            'monthlyChart' => $monthlyChart,
            'contributions' => $contributions,
            'pledges' => $pledges,
            'services' => $services,
            'disputes' => $disputes,
            'contributionTypes' => Donation::TYPES,
            'paymentMethods' => Donation::PAYMENT_METHODS,
            'disputeTypes' => ContributionDispute::DISPLAY_REQUEST_TYPES,
            'filters' => [
                'year' => (string) $year,
                'date_from' => (string) ($dateFrom ?? ''),
                'date_to' => (string) ($dateTo ?? ''),
                'contribution_type' => (string) ($typeFilter ?? ''),
                'status' => (string) ($statusFilter ?? ''),
            ],
            'preferences' => $user->resolvedCommunicationPreferences(),
        ]);
    }

    public function reportForm(Request $request): Response
    {
        abort_unless((bool) config('features.giving'), 404);

        $user = $request->user();
        abort_unless($user && $user->hasGivingPermission('view_own_giving'), 403);

        $member = $this->resolveAuthenticatedMember($user);
        abort_unless($member !== null, 403);

        $services = DevotionSession::query()
            ->orderByDesc('session_date')
            ->limit(20)
            ->get(['id', 'name', 'session_date']);

        $pledges = $member->pledges()
            ->whereIn('status', ['Active', 'Overdue'])
            ->orderByDesc('created_at')
            ->get(['id', 'title', 'pledged_amount', 'amount_paid']);

        return Inertia::render('Giving/SelfReport', [
            'member' => [
                'id' => $member->id,
                'full_name' => $member->full_name,
            ],
            'contributionTypes' => Donation::TYPES,
            'paymentMethods' => Donation::PAYMENT_METHODS,
            'services' => $services,
            'pledges' => $pledges,
        ]);
    }

    public function storeSelfReported(Request $request): RedirectResponse
    {
        abort_unless((bool) config('features.giving'), 404);

        $user = $request->user();
        abort_unless($user && $user->hasGivingPermission('view_own_giving'), 403);

        $member = $this->resolveAuthenticatedMember($user);
        abort_unless($member !== null, 403);

        // Reject any attempt by a member to specify another member_id
        if ($request->filled('member_id') && (string) $request->input('member_id') !== (string) $member->id) {
            abort(403, 'You cannot self-report a contribution on behalf of another member.');
        }

        $validated = $request->validate([
            'contribution_type' => ['required', Rule::in(Donation::TYPES)],
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency' => ['nullable', Rule::in(['NGN'])],
            'contribution_date' => ['required', 'date', 'before_or_equal:today'],
            'payment_method' => ['required', Rule::in(Donation::PAYMENT_METHODS)],
            'reference' => ['nullable', 'string', 'max:120'],
            'transaction_reference' => ['nullable', 'string', 'max:120'],
            'service_id' => ['nullable', 'uuid', 'exists:devotion_sessions,id'],
            'pledge_id' => ['nullable', 'uuid', 'exists:pledges,id'],
            'notes' => ['nullable', 'string', 'max:1500'],
        ]);

        if (! empty($validated['pledge_id'])) {
            $pledge = Pledge::find($validated['pledge_id']);
            abort_unless($pledge && $pledge->member_id === $member->id, 403);
        }

        $typeModel = ContributionType::firstOrCreate(
            ['slug' => Str::slug($validated['contribution_type'])],
            ['name' => $validated['contribution_type'], 'is_active' => true]
        );

        $reference = $validated['reference'] ?? $validated['transaction_reference'] ?? null;

        $contribution = Donation::create([
            'member_id' => $member->id,
            'donor_type' => 'member',
            'is_anonymous' => false,
            'contribution_type_id' => $typeModel->id,
            'contribution_type' => $validated['contribution_type'],
            'fund' => $validated['contribution_type'],
            'amount' => round((float) $validated['amount'], 2),
            'currency' => 'NGN',
            'donation_date' => $validated['contribution_date'],
            'service_id' => $validated['service_id'] ?? null,
            'pledge_id' => $validated['pledge_id'] ?? null,
            'payment_method' => $validated['payment_method'],
            'external_reference' => $reference,
            'status' => 'Self Reported',
            'entry_source' => 'self_reported',
            'self_reported_at' => now(),
            'notes' => $validated['notes'] ?? null,
            'recorded_by' => $user->id,
        ]);

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'self_reported_contribution_created',
            'auditable_type' => Donation::class,
            'auditable_id' => (string) $contribution->id,
            'old_values' => null,
            'new_values' => [
                'contribution_type' => $contribution->contribution_type,
                'amount' => (float) $contribution->amount,
                'currency' => 'NGN',
                'payment_method' => $contribution->payment_method,
                'status' => 'Self Reported',
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        InAppNotification::create([
            'recipient_user_id' => $user->id,
            'type' => 'giving',
            'title' => 'Contribution Self-Reported (Awaiting Verification)',
            'message' => 'Your self-reported contribution has been submitted for church finance verification. It will appear in your verified total once reconciled.',
            'status' => 'unread',
            'priority' => 'normal',
            'action_url' => '/my-giving',
        ]);

        return redirect()->route('my-giving.index')->with('success', 'Self-reported contribution submitted (Awaiting verification).');
    }

    public function updateSelfReported(Request $request, Donation $contribution): RedirectResponse
    {
        abort_unless((bool) config('features.giving'), 404);

        $user = $request->user();
        $member = $this->resolveAuthenticatedMember($user);
        abort_unless($member && $contribution->member_id === $member->id, 403);

        if (! $contribution->canBeModifiedByMember()) {
            abort(403, 'Verified, reversed, or cancelled contributions cannot be edited directly. Please use Report a Problem.');
        }

        $validated = $request->validate([
            'contribution_type' => ['required', Rule::in(Donation::TYPES)],
            'amount' => ['required', 'numeric', 'gt:0'],
            'contribution_date' => ['required', 'date', 'before_or_equal:today'],
            'payment_method' => ['required', Rule::in(Donation::PAYMENT_METHODS)],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1500'],
        ]);

        $oldValues = [
            'contribution_type' => $contribution->resolvedType(),
            'amount' => (float) $contribution->amount,
            'donation_date' => $contribution->donation_date?->toDateString(),
            'payment_method' => $contribution->payment_method,
        ];

        $contribution->update([
            'contribution_type' => $validated['contribution_type'],
            'fund' => $validated['contribution_type'],
            'amount' => round((float) $validated['amount'], 2),
            'donation_date' => $validated['contribution_date'],
            'payment_method' => $validated['payment_method'],
            'external_reference' => $validated['reference'] ?? $contribution->external_reference,
            'notes' => $validated['notes'] ?? $contribution->notes,
        ]);

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'self_reported_contribution_updated',
            'auditable_type' => Donation::class,
            'auditable_id' => (string) $contribution->id,
            'old_values' => $oldValues,
            'new_values' => [
                'contribution_type' => $contribution->contribution_type,
                'amount' => (float) $contribution->amount,
                'donation_date' => $contribution->donation_date?->toDateString(),
                'payment_method' => $contribution->payment_method,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Self-reported contribution updated.');
    }

    public function cancelSelfReported(Request $request, Donation $contribution): RedirectResponse
    {
        abort_unless((bool) config('features.giving'), 404);

        $user = $request->user();
        $member = $this->resolveAuthenticatedMember($user);
        abort_unless($member && $contribution->member_id === $member->id, 403);

        if (! $contribution->canBeModifiedByMember()) {
            abort(403, 'Verified contributions cannot be cancelled by a member.');
        }

        $oldStatus = $contribution->status;
        $contribution->update(['status' => 'Cancelled']);

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'self_reported_contribution_updated',
            'auditable_type' => Donation::class,
            'auditable_id' => (string) $contribution->id,
            'old_values' => ['status' => $oldStatus],
            'new_values' => ['status' => 'Cancelled'],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Self-reported contribution cancelled.');
    }

    public function statement(Request $request): Response
    {
        abort_unless((bool) config('features.giving'), 404);

        $user = $request->user();
        abort_unless($user && $user->hasGivingPermission('generate_statement'), 403);

        $member = $this->resolveAuthenticatedMember($user);
        abort_unless($member !== null, 403);

        $period = (string) $request->query('period', 'current_year');
        $now = now();

        if ($period === 'previous_year') {
            $start = $now->copy()->subYear()->startOfYear();
            $end = $now->copy()->subYear()->endOfYear();
            $periodLabel = 'Annual Statement · '.$start->year;
        } elseif ($period === 'custom' && $request->filled('date_from') && $request->filled('date_to')) {
            $start = Carbon::parse($request->query('date_from'))->startOfDay();
            $end = Carbon::parse($request->query('date_to'))->endOfDay();
            $periodLabel = $start->format('M j, Y').' – '.$end->format('M j, Y');
        } else {
            $start = $now->copy()->startOfYear();
            $end = $now->copy()->endOfYear();
            $periodLabel = 'Annual Statement · '.$start->year;
        }

        // Statements ONLY include Verified contributions
        $verifiedContributions = Donation::query()
            ->where('member_id', $member->id)
            ->settled()
            ->whereBetween('donation_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('donation_date')
            ->get()
            ->map(fn (Donation $d) => $this->serializeMemberContribution($d));

        $totalVerified = round((float) $verifiedContributions->sum('amount'), 2);
        $byType = $verifiedContributions
            ->groupBy('contribution_type')
            ->map(fn ($rows, $type) => [
                'type' => $type,
                'count' => $rows->count(),
                'amount' => round((float) $rows->sum('amount'), 2),
            ])
            ->values();

        $statementReference = 'STM-'.$now->format('Ymd').'-'.strtoupper(substr(md5($member->id.$start->toDateString().$end->toDateString()), 0, 8));

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'statement_generated',
            'auditable_type' => Member::class,
            'auditable_id' => (string) $member->getKey(),
            'old_values' => null,
            'new_values' => [
                'statement_reference' => $statementReference,
                'period' => $periodLabel,
                'total_verified_ngn' => $totalVerified,
                'count' => $verifiedContributions->count(),
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return Inertia::render('Giving/Statement', [
            'statement' => [
                'reference' => $statementReference,
                'generated_at' => $now->toISOString(),
                'period_label' => $periodLabel,
                'date_from' => $start->toDateString(),
                'date_to' => $end->toDateString(),
                'member_name' => $member->full_name,
                'member_email' => $member->email,
                'total_verified' => $totalVerified,
                'currency' => 'NGN',
                'by_type' => $byType,
                'contributions' => $verifiedContributions->values(),
                'disclaimer' => 'This contribution statement reflects verified giving records available in Petra Church CRM as of the generation timestamp. It is provided for personal stewardship records and does not constitute an official statutory tax deductibility certificate unless formally confirmed by church legal/finance counsel.',
            ],
        ]);
    }

    public function receipt(Request $request, Donation $contribution): Response
    {
        abort_unless((bool) config('features.giving'), 404);

        $user = $request->user();
        $member = $this->resolveAuthenticatedMember($user);

        abort_unless(
            ($member && $contribution->member_id === $member->id) || ($user && $user->hasGivingPermission('access_named_donor_reconciliation')),
            403
        );

        abort_unless($contribution->isVerified(), 422, 'Confirmed receipts are only available for verified contributions.');

        if (! $contribution->verification_code) {
            $contribution->update([
                'verification_code' => 'VRF-'.strtoupper(Str::random(16)),
            ]);
        }

        if (! $contribution->receipt_number) {
            $contribution->update([
                'receipt_number' => 'PTR-'.now()->format('Y').'-'.strtoupper(substr(str_replace('-', '', $contribution->id), 0, 8)),
            ]);
        }

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'receipt_generated',
            'auditable_type' => Donation::class,
            'auditable_id' => (string) $contribution->getKey(),
            'old_values' => null,
            'new_values' => [
                'receipt_number' => $contribution->receipt_number,
                'amount' => (float) $contribution->amount,
                'currency' => $contribution->currency,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return Inertia::render('Giving/Receipt', [
            'receipt' => [
                'id' => $contribution->id,
                'receipt_number' => $contribution->receipt_number,
                'verification_code' => $contribution->verification_code,
                'member_name' => $contribution->is_anonymous ? 'Anonymous Donor' : ($contribution->member?->full_name ?? 'Church Member'),
                'contribution_type' => $contribution->resolvedType(),
                'amount' => (float) $contribution->amount,
                'currency' => 'NGN',
                'contribution_date' => $contribution->donation_date?->toDateString(),
                'payment_method' => $contribution->payment_method ?: 'Recorded',
                'status' => $contribution->normalizedStatus(),
                'issued_at' => ($contribution->verified_at ?? $contribution->processed_at ?? $contribution->created_at)?->toISOString(),
            ],
        ]);
    }

    public function verifyReceiptPublic(string $code): Response
    {
        abort_unless((bool) config('features.giving'), 404);

        $contribution = Donation::query()
            ->where('verification_code', $code)
            ->orWhere('receipt_number', $code)
            ->first();

        $valid = $contribution && $contribution->isVerified();

        return Inertia::render('Public/ReceiptVerify', [
            'code' => $code,
            'valid' => (bool) $valid,
            'receipt' => $valid ? [
                'receipt_number' => $contribution->receipt_number,
                'verification_code' => $contribution->verification_code,
                'contribution_type' => $contribution->resolvedType(),
                'amount' => (float) $contribution->amount,
                'currency' => 'NGN',
                'contribution_date' => $contribution->donation_date?->toDateString(),
                'status' => $contribution->normalizedStatus(),
                'donor_reference' => $contribution->is_anonymous || ! $contribution->member ? 'Anonymous' : $contribution->member->donor_alias,
            ] : null,
        ]);
    }

    public function storePledge(Request $request): RedirectResponse
    {
        abort_unless((bool) config('features.giving'), 404);

        $user = $request->user();
        $member = $this->resolveAuthenticatedMember($user);
        abort_unless($member !== null, 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'pledged_amount' => ['required', 'numeric', 'min:100'],
            'start_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $pledge = Pledge::create([
            'member_id' => $member->id,
            'title' => $validated['title'],
            'pledged_amount' => round((float) $validated['pledged_amount'], 2),
            'amount_paid' => 0,
            'currency' => 'NGN',
            'start_date' => $validated['start_date'],
            'due_date' => $validated['due_date'] ?? null,
            'status' => 'Active',
            'notes' => $validated['notes'] ?? null,
            'created_by' => $user->id,
        ]);

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'pledge_created',
            'auditable_type' => Pledge::class,
            'auditable_id' => (string) $pledge->getKey(),
            'old_values' => null,
            'new_values' => [
                'title' => $pledge->title,
                'pledged_amount' => (float) $pledge->pledged_amount,
                'currency' => 'NGN',
                'status' => $pledge->status,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Pledge commitment created.');
    }

    public function cancelPledge(Request $request, Pledge $pledge): RedirectResponse
    {
        abort_unless((bool) config('features.giving'), 404);

        $user = $request->user();
        $member = $this->resolveAuthenticatedMember($user);
        abort_unless($member && $pledge->member_id === $member->id, 403);

        if ($pledge->status !== 'Active') {
            return back()->withErrors(['pledge' => 'Only active pledges can be cancelled.']);
        }

        $oldStatus = $pledge->status;
        $pledge->update(['status' => 'Cancelled']);

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'pledge_updated',
            'auditable_type' => Pledge::class,
            'auditable_id' => (string) $pledge->getKey(),
            'old_values' => ['status' => $oldStatus],
            'new_values' => ['status' => 'Cancelled'],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Future pledge commitment cancelled.');
    }

    public function storeDispute(Request $request): RedirectResponse
    {
        abort_unless((bool) config('features.giving'), 404);

        $user = $request->user();
        $member = $this->resolveAuthenticatedMember($user);
        abort_unless($member !== null, 403);

        $validated = $request->validate([
            'contribution_id' => ['nullable', 'uuid', 'exists:donations,id'],
            'request_type' => ['required', Rule::in(ContributionDispute::REQUEST_TYPES)],
            'description' => ['required', 'string', 'max:2500'],
            'supporting_reference' => ['nullable', 'string', 'max:160'],
        ]);

        if (! empty($validated['contribution_id'])) {
            $contribution = Donation::find($validated['contribution_id']);
            abort_unless($contribution && $contribution->member_id === $member->id, 403);
        }

        $dispute = ContributionDispute::create([
            'member_id' => $member->id,
            'contribution_id' => $validated['contribution_id'] ?? null,
            'request_type' => $validated['request_type'],
            'description' => $validated['description'],
            'supporting_reference' => $validated['supporting_reference'] ?? null,
            'status' => 'Submitted',
        ]);

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'contribution_disputed',
            'auditable_type' => ContributionDispute::class,
            'auditable_id' => (string) $dispute->getKey(),
            'old_values' => null,
            'new_values' => [
                'request_type' => $dispute->request_type,
                'contribution_id' => $dispute->contribution_id,
                'status' => $dispute->status,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Your finance review request has been submitted. The original contribution record remains unchanged pending review.');
    }

    public function updateSelfProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $member = $this->resolveAuthenticatedMember($user);
        abort_unless($member !== null, 403);

        $validated = $request->validate([
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:24'],
            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:40'],
        ]);

        $oldValues = $member->only(array_keys($validated));
        $member->update($validated);

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'member_self_profile_updated',
            'auditable_type' => Member::class,
            'auditable_id' => (string) $member->getKey(),
            'old_values' => $oldValues,
            'new_values' => $validated,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Your contact profile has been updated.');
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $validated = $request->validate([
            'contribution_recorded' => ['required', 'boolean'],
            'pledge_reminders' => ['required', 'boolean'],
            'event_updates' => ['required', 'boolean'],
            'newsletters' => ['required', 'boolean'],
            'email' => ['required', 'boolean'],
            'receipt_delivery' => ['required', Rule::in(['portal', 'email_notification'])],
        ]);

        $old = $user->resolvedCommunicationPreferences();
        $user->update(['communication_preferences' => $validated]);

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'communication_preferences_updated',
            'auditable_type' => User::class,
            'auditable_id' => (string) $user->getKey(),
            'old_values' => $old,
            'new_values' => $validated,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Communication preferences saved. Essential security and account notices remain active.');
    }

    public function storePrivacyOrCorrectionRequest(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $validated = $request->validate([
            'type' => ['required', Rule::in(['profile_correction', 'data_export', 'privacy_inquiry'])],
            'details' => ['required', 'string', 'max:2500'],
        ]);

        $privacyRequest = PrivacyRequest::create([
            'user_id' => $user->id,
            'type' => $validated['type'],
            'status' => 'submitted',
            'details' => $validated['details'],
            'requested_at' => now(),
        ]);

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'privacy_or_correction_requested',
            'auditable_type' => PrivacyRequest::class,
            'auditable_id' => (string) $privacyRequest->getKey(),
            'old_values' => null,
            'new_values' => [
                'type' => $privacyRequest->type,
                'status' => $privacyRequest->status,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Your request has been logged for staff review.');
    }

    public function markNotificationRead(Request $request, InAppNotification $notification): RedirectResponse
    {
        abort_unless($notification->recipient_user_id === $request->user()?->id, 403);

        $notification->update([
            'status' => 'read',
            'read_at' => now(),
        ]);

        return back();
    }

    protected function resolveAuthenticatedMember(?User $user): ?Member
    {
        if (! $user) {
            return null;
        }

        if ($user->member_id) {
            return Member::find($user->member_id);
        }

        $member = Member::whereRaw('LOWER(email) = ?', [strtolower($user->email)])->first();
        if ($member) {
            $user->update(['member_id' => $member->id]);
        }

        return $member;
    }

    protected function serializeMemberContribution(Donation $d): array
    {
        return [
            'id' => $d->id,
            'date' => $d->donation_date?->toDateString(),
            'contribution_type' => $d->resolvedType(),
            'amount' => round((float) $d->amount, 2),
            'currency' => 'NGN',
            'payment_method' => $d->payment_method ?: 'Recorded',
            'receipt_reference' => $d->receipt_number ?: ($d->external_reference ?: 'Awaiting Verification'),
            'external_reference' => $d->external_reference,
            'notes' => $d->notes,
            'status' => $d->normalizedStatus(),
            'entry_source' => $d->entry_source ?: 'staff_recorded',
            'can_download_receipt' => $d->isVerified(),
            'can_edit_self_reported' => $d->canBeModifiedByMember(),
        ];
    }
}
