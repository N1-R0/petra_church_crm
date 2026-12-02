<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ContributionDispute;
use App\Models\ContributionType;
use App\Models\DevotionSession;
use App\Models\Donation;
use App\Models\ExternalDonor;
use App\Models\Member;
use App\Models\Notification as InAppNotification;
use App\Models\Pledge;
use App\Notifications\GivingActivityNotification;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class GivingAdministrationController extends Controller
{
    public function dashboard(Request $request): Response
    {
        abort_unless((bool) config('features.giving'), 404);

        $user = $request->user();
        abort_unless($user && $user->hasGivingPermission('view_aggregate_giving'), 403);

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'finance_portal_accessed',
            'auditable_type' => Donation::class,
            'auditable_id' => 'finance_overview',
            'old_values' => null,
            'new_values' => ['path' => $request->path()],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $now = now();
        $threshold = max(1, (int) config('features.giving_privacy_threshold', 5));

        $settledQuery = Donation::query()->settled();

        $totalThisYear = (float) (clone $settledQuery)->whereYear('donation_date', $now->year)->sum('amount');
        $totalThisMonth = (float) (clone $settledQuery)
            ->whereBetween('donation_date', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->sum('amount');

        $prevMonthStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $prevMonthEnd = $now->copy()->subMonthNoOverflow()->endOfMonth();
        $totalLastMonth = (float) (clone $settledQuery)
            ->whereBetween('donation_date', [$prevMonthStart, $prevMonthEnd])
            ->sum('amount');

        $monthComparisonPercent = $totalLastMonth > 0
            ? round((($totalThisMonth - $totalLastMonth) / $totalLastMonth) * 100, 1)
            : ($totalThisMonth > 0 ? 100.0 : 0.0);

        $pendingCount = Donation::query()->pendingVerification()->count();
        $pendingAmount = (float) Donation::query()->pendingVerification()->sum('amount');
        $reversedOrCancelledAmount = (float) Donation::query()->reversedOrCancelled()->sum('amount');

        $activePledgeTotal = (float) Pledge::query()->whereIn('status', ['Active', 'Overdue', 'Fulfilled'])->sum('pledged_amount');
        $pledgePaidTotal = (float) Pledge::query()->whereIn('status', ['Active', 'Overdue', 'Fulfilled'])->sum('amount_paid');
        $pledgeFulfilmentRate = $activePledgeTotal > 0 ? round(($pledgePaidTotal / $activePledgeTotal) * 100, 1) : 0.0;

        $months = collect(range(11, 0))->map(fn (int $i) => $now->copy()->subMonths($i)->startOfMonth());
        $givingByMonth = $months->map(fn (Carbon $month) => [
            'label' => $month->format('M Y'),
            'shortLabel' => $month->format('M'),
            'value' => round((float) Donation::query()
                ->settled()
                ->whereBetween('donation_date', [$month, $month->copy()->endOfMonth()])
                ->sum('amount'), 2),
        ]);

        $allSettledThisYear = Donation::query()
            ->with('service:id,name,session_date')
            ->settled()
            ->whereYear('donation_date', $now->year)
            ->get();

        $givingByType = $this->applyPrivacyThreshold(
            $allSettledThisYear->groupBy(fn (Donation $d) => $d->resolvedType()),
            $threshold
        );

        $givingByPaymentMethod = $this->applyPrivacyThreshold(
            $allSettledThisYear->groupBy(fn (Donation $d) => $d->payment_method ?: 'Other'),
            $threshold
        );

        $givingByService = $this->applyPrivacyThreshold(
            $allSettledThisYear->groupBy(fn (Donation $d) => $d->service?->name ?: 'General / Unassigned Service'),
            $threshold
        );

        $memberGivingTotal = round((float) $allSettledThisYear->filter(fn (Donation $d) => $d->resolvedDonorType() === 'member')->sum('amount'), 2);
        $externalGivingTotal = round((float) $allSettledThisYear->filter(fn (Donation $d) => $d->resolvedDonorType() === 'external')->sum('amount'), 2);
        $anonymousGivingTotal = round((float) $allSettledThisYear->filter(fn (Donation $d) => $d->resolvedDonorType() === 'anonymous')->sum('amount'), 2);

        $givingByDonorCategory = [
            ['label' => 'Member Giving', 'value' => $memberGivingTotal],
            ['label' => 'External Giving', 'value' => $externalGivingTotal],
            ['label' => 'Anonymous Giving', 'value' => $anonymousGivingTotal],
        ];

        $recentOperationalActivity = Donation::query()
            ->with(['member:id,first_name,last_name', 'externalDonor:id,full_name'])
            ->latest('updated_at')
            ->limit(10)
            ->get()
            ->map(function (Donation $d) {
                $donorRef = 'ANON-DONOR';
                if (! $d->is_anonymous) {
                    if ($d->member) {
                        $donorRef = $d->member->donor_alias;
                    } elseif ($d->externalDonor) {
                        $donorRef = $d->externalDonor->donor_alias;
                    }
                }

                return [
                    'id' => $d->id,
                    'donor_reference' => $donorRef,
                    'donor_type' => $d->resolvedDonorType(),
                    'contribution_type' => $d->resolvedType(),
                    'amount' => round((float) $d->amount, 2),
                    'currency' => 'NGN',
                    'date' => $d->donation_date?->toDateString(),
                    'payment_method' => $d->payment_method ?: 'Other',
                    'receipt_reference' => $d->receipt_number ?: ($d->external_reference ?: '—'),
                    'status' => $d->normalizedStatus(),
                ];
            });

        $openDisputesCount = ContributionDispute::query()
            ->whereIn('status', ['Submitted', 'Under Review'])
            ->count();

        return Inertia::render('Admin/Giving/Dashboard', [
            'metrics' => [
                'totalThisYear' => round($totalThisYear, 2),
                'totalThisMonth' => round($totalThisMonth, 2),
                'totalLastMonth' => round($totalLastMonth, 2),
                'monthComparisonPercent' => $monthComparisonPercent,
                'pendingCount' => $pendingCount,
                'pendingAmount' => round($pendingAmount, 2),
                'reversedOrCancelledAmount' => round($reversedOrCancelledAmount, 2),
                'activePledgeTotal' => round($activePledgeTotal, 2),
                'pledgePaidTotal' => round($pledgePaidTotal, 2),
                'pledgeFulfilmentRate' => $pledgeFulfilmentRate,
                'openDisputesCount' => $openDisputesCount,
                'privacyThreshold' => $threshold,
            ],
            'givingByMonth' => $givingByMonth,
            'givingByType' => $givingByType,
            'givingByPaymentMethod' => $givingByPaymentMethod,
            'givingByService' => $givingByService,
            'givingByDonorCategory' => $givingByDonorCategory,
            'recentActivity' => $recentOperationalActivity,
            'can' => [
                'record' => $user->hasGivingPermission('record_contribution'),
                'verify' => $user->hasGivingPermission('verify_contribution'),
                'reverse' => $user->hasGivingPermission('reverse_contribution'),
                'export' => $user->hasGivingPermission('export_aggregate_report'),
                'namedReconciliation' => $user->hasGivingPermission('access_named_donor_reconciliation'),
            ],
        ]);
    }

    public function contributions(Request $request): Response
    {
        abort_unless((bool) config('features.giving'), 404);

        $user = $request->user();
        abort_unless(
            $user && (
                $user->hasGivingPermission('view_aggregate_giving')
                || $user->hasGivingPermission('record_contribution')
                || $user->hasGivingPermission('verify_contribution')
                || $user->hasGivingPermission('reverse_contribution')
                || $user->hasGivingPermission('access_named_donor_reconciliation')
            ),
            403
        );

        $namedMode = $request->boolean('named') && $user->hasGivingPermission('access_named_donor_reconciliation');

        if ($request->boolean('named') && ! $user->hasGivingPermission('access_named_donor_reconciliation')) {
            abort(403, 'You do not have permission to access named donor reconciliation records.');
        }

        if ($namedMode) {
            $this->logNamedDonorAccess($user->id, $request, 'reconciliation_ledger');
        }

        $statusFilter = (string) $request->query('status', '');
        $typeFilter = (string) $request->query('contribution_type', '');
        $methodFilter = (string) $request->query('payment_method', '');
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');

        $contributions = Donation::query()
            ->with(['member:id,first_name,last_name,email', 'externalDonor:id,full_name,email', 'service:id,name,session_date', 'pledge:id,title'])
            ->when($statusFilter !== '', function ($q) use ($statusFilter) {
                $normalized = strtolower($statusFilter);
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
            })
            ->when($typeFilter !== '', fn ($q) => $q->where(fn ($sub) => $sub->where('contribution_type', $typeFilter)->orWhere('fund', $typeFilter)))
            ->when($methodFilter !== '', fn ($q) => $q->where('payment_method', $methodFilter))
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('donation_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('donation_date', '<=', $dateTo))
            ->orderByDesc('donation_date')
            ->orderByDesc('created_at')
            ->paginate(20)
            ->through(fn (Donation $d) => $this->serializeAdminContribution($d, $namedMode))
            ->withQueryString();

        $disputes = ContributionDispute::query()
            ->with(['member:id,first_name,last_name', 'contribution:id,receipt_number,amount'])
            ->orderByDesc('created_at')
            ->limit(25)
            ->get()
            ->map(fn (ContributionDispute $dispute) => [
                'id' => $dispute->id,
                'donor_display' => $dispute->member ? ($namedMode ? $dispute->member->full_name : $dispute->member->maskedName()) : 'Member',
                'request_type' => $dispute->request_type,
                'description' => $dispute->description,
                'supporting_reference' => $dispute->supporting_reference,
                'contribution_receipt' => $dispute->contribution?->receipt_number,
                'status' => $dispute->status,
                'resolution_summary' => $dispute->resolution_summary,
                'created_at' => $dispute->created_at?->toISOString(),
            ]);

        $pledges = Pledge::query()
            ->with('member:id,first_name,last_name')
            ->orderByDesc('created_at')
            ->limit(25)
            ->get()
            ->map(fn (Pledge $pledge) => [
                'id' => $pledge->id,
                'donor_display' => $pledge->member ? ($namedMode ? $pledge->member->full_name : $pledge->member->maskedName()) : 'Member',
                'title' => $pledge->title,
                'pledged_amount' => round((float) $pledge->pledged_amount, 2),
                'amount_paid' => round((float) $pledge->amount_paid, 2),
                'remaining_amount' => $pledge->remaining_amount,
                'progress_percentage' => $pledge->progress_percentage,
                'start_date' => $pledge->start_date?->toDateString(),
                'due_date' => $pledge->due_date?->toDateString(),
                'status' => $pledge->status,
            ]);

        return Inertia::render('Admin/Giving/Contributions', [
            'contributions' => $contributions,
            'disputes' => $disputes,
            'pledges' => $pledges,
            'namedMode' => $namedMode,
            'contributionTypes' => Donation::TYPES,
            'paymentMethods' => Donation::PAYMENT_METHODS,
            'statuses' => Donation::STATUSES,
            'disputeStatuses' => ContributionDispute::STATUSES,
            'filters' => [
                'status' => $statusFilter,
                'contribution_type' => $typeFilter,
                'payment_method' => $methodFilter,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'named' => $namedMode ? '1' : '0',
            ],
            'can' => [
                'record' => $user->hasGivingPermission('record_contribution'),
                'verify' => $user->hasGivingPermission('verify_contribution'),
                'reverse' => $user->hasGivingPermission('reverse_contribution'),
                'export' => $user->hasGivingPermission('export_aggregate_report'),
                'namedReconciliation' => $user->hasGivingPermission('access_named_donor_reconciliation'),
            ],
        ]);
    }

    public function reconciliation(Request $request): Response
    {
        abort_unless((bool) config('features.giving'), 404);

        $user = $request->user();
        abort_unless(
            $user && (
                $user->hasGivingPermission('verify_contribution')
                || $user->hasGivingPermission('access_named_donor_reconciliation')
            ),
            403
        );

        $namedMode = $user->hasGivingPermission('access_named_donor_reconciliation');

        if ($namedMode) {
            $this->logNamedDonorAccess($user->id, $request, 'reconciliation_queue');
        }

        $queueItems = Donation::query()
            ->with(['member:id,first_name,last_name,email', 'externalDonor:id,full_name,email', 'service:id,name', 'pledge:id,title'])
            ->whereIn('status', ['Self Reported', 'Pending Verification', 'Pending', 'Disputed', 'pending'])
            ->orderByDesc('donation_date')
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(fn (Donation $d) => $this->serializeAdminContribution($d, $namedMode));

        $disputes = ContributionDispute::query()
            ->with(['member:id,first_name,last_name', 'contribution:id,receipt_number,amount'])
            ->whereIn('status', ['Submitted', 'Under Review'])
            ->orderByDesc('created_at')
            ->limit(30)
            ->get()
            ->map(fn (ContributionDispute $dispute) => [
                'id' => $dispute->id,
                'donor_display' => $dispute->member ? ($namedMode ? $dispute->member->full_name : $dispute->member->maskedName()) : 'Member',
                'request_type' => $dispute->request_type,
                'description' => $dispute->description,
                'supporting_reference' => $dispute->supporting_reference,
                'contribution_receipt' => $dispute->contribution?->receipt_number,
                'status' => $dispute->status,
                'resolution_summary' => $dispute->resolution_summary,
                'created_at' => $dispute->created_at?->toISOString(),
            ]);

        return Inertia::render('Admin/Giving/Reconciliation', [
            'queueItems' => $queueItems,
            'disputes' => $disputes,
            'namedMode' => $namedMode,
            'can' => [
                'verify' => $user->hasGivingPermission('verify_contribution'),
                'reverse' => $user->hasGivingPermission('reverse_contribution'),
                'namedReconciliation' => $namedMode,
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless((bool) config('features.giving'), 404);

        $user = $request->user();
        abort_unless($user && $user->hasGivingPermission('record_contribution'), 403);

        $members = Member::query()
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name', 'email']);

        $externalDonors = ExternalDonor::query()
            ->orderBy('full_name')
            ->limit(50)
            ->get(['id', 'full_name', 'email', 'phone']);

        $services = DevotionSession::query()
            ->orderByDesc('session_date')
            ->limit(25)
            ->get(['id', 'name', 'session_date']);

        $pledges = Pledge::query()
            ->whereIn('status', ['Active', 'Overdue'])
            ->orderByDesc('created_at')
            ->get(['id', 'member_id', 'title', 'pledged_amount', 'amount_paid']);

        return Inertia::render('Admin/Giving/CreateContribution', [
            'members' => $members->map(fn (Member $m) => [
                'id' => $m->id,
                'full_name' => $m->full_name,
                'donor_alias' => $m->donor_alias,
                'email' => $m->email,
            ]),
            'externalDonors' => $externalDonors,
            'services' => $services,
            'pledges' => $pledges,
            'contributionTypes' => Donation::TYPES,
            'paymentMethods' => Donation::PAYMENT_METHODS,
            'canVerifyImmediately' => $user->hasGivingPermission('verify_contribution'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless((bool) config('features.giving'), 404);

        $user = $request->user();
        abort_unless($user && $user->hasGivingPermission('record_contribution'), 403);

        $validated = $request->validate([
            'donor_type' => ['nullable', Rule::in(Donation::DONOR_TYPES)],
            'is_anonymous' => ['nullable', 'boolean'],
            'member_id' => ['nullable', 'uuid', 'exists:members,id'],
            'external_donor_id' => ['nullable', 'uuid', 'exists:external_donors,id'],
            'external_donor_name' => ['nullable', 'string', 'max:180'],
            'external_donor_email' => ['nullable', 'email', 'max:190'],
            'external_donor_phone' => ['nullable', 'string', 'max:40'],
            'external_donor_consent' => ['nullable', 'boolean'],
            'contribution_type' => ['required', Rule::in(Donation::TYPES)],
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency' => ['required', Rule::in(['NGN'])],
            'contribution_date' => ['required', 'date', 'before_or_equal:today'],
            'payment_method' => ['required', Rule::in(Donation::PAYMENT_METHODS)],
            'reference' => ['nullable', 'string', 'max:120', Rule::unique('donations', 'external_reference')],
            'service_id' => ['nullable', 'uuid', 'exists:devotion_sessions,id'],
            'pledge_id' => ['nullable', 'uuid', 'exists:pledges,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'verify_now' => ['nullable', 'boolean'],
        ]);

        $donorType = $validated['donor_type'] ?? ($request->boolean('is_anonymous') ? 'anonymous' : 'member');
        $isAnonymous = $donorType === 'anonymous' || $request->boolean('is_anonymous');

        $memberId = null;
        $externalDonorId = null;

        if ($isAnonymous) {
            $donorType = 'anonymous';
        } elseif ($donorType === 'external') {
            if (! empty($validated['external_donor_id'])) {
                $externalDonorId = $validated['external_donor_id'];
            } elseif (! empty(trim((string) ($validated['external_donor_name'] ?? '')))) {
                $extDonor = ExternalDonor::create([
                    'full_name' => trim($validated['external_donor_name']),
                    'email' => $validated['external_donor_email'] ?? null,
                    'phone' => $validated['external_donor_phone'] ?? null,
                    'consent_granted' => $request->boolean('external_donor_consent'),
                ]);
                $externalDonorId = $extDonor->id;
            } else {
                return back()->withErrors(['external_donor_name' => 'Provide the external donor name or select an existing external donor.']);
            }
        } else {
            if (empty($validated['member_id'])) {
                return back()->withErrors(['member_id' => 'Select a church member, external donor, or mark the contribution as anonymous.']);
            }
            $memberId = $validated['member_id'];
        }

        $verifyNow = $request->boolean('verify_now') && $user->hasGivingPermission('verify_contribution');
        $status = $verifyNow ? 'Verified' : 'Pending';

        $typeModel = ContributionType::firstOrCreate(
            ['slug' => Str::slug($validated['contribution_type'])],
            ['name' => $validated['contribution_type'], 'is_active' => true]
        );

        $receiptNumber = 'PTR-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        $verificationCode = 'VRF-'.strtoupper(Str::random(16));

        $contribution = Donation::create([
            'member_id' => $memberId,
            'donor_type' => $donorType,
            'external_donor_id' => $externalDonorId,
            'is_anonymous' => $isAnonymous,
            'contribution_type_id' => $typeModel->id,
            'contribution_type' => $validated['contribution_type'],
            'fund' => $validated['contribution_type'],
            'amount' => round((float) $validated['amount'], 2),
            'currency' => 'NGN',
            'donation_date' => $validated['contribution_date'],
            'service_id' => $validated['service_id'] ?? null,
            'pledge_id' => $validated['pledge_id'] ?? null,
            'payment_method' => $validated['payment_method'],
            'external_reference' => $validated['reference'] ?? null,
            'receipt_number' => $receiptNumber,
            'verification_code' => $verificationCode,
            'status' => $status,
            'entry_source' => 'staff_recorded',
            'processed_at' => $verifyNow ? now() : null,
            'notes' => $validated['notes'] ?? null,
            'recorded_by' => $user->id,
            'verified_by' => $verifyNow ? $user->id : null,
            'verified_at' => $verifyNow ? now() : null,
        ]);

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'contribution_recorded',
            'auditable_type' => Donation::class,
            'auditable_id' => (string) $contribution->getKey(),
            'old_values' => null,
            'new_values' => [
                'donor_type' => $donorType,
                'contribution_type' => $contribution->contribution_type,
                'amount' => (float) $contribution->amount,
                'currency' => 'NGN',
                'payment_method' => $contribution->payment_method,
                'status' => $contribution->status,
                'is_anonymous' => $contribution->is_anonymous,
                'receipt_number' => $contribution->receipt_number,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($verifyNow) {
            AuditLog::query()->create([
                'user_id' => $user->id,
                'event' => 'contribution_verified',
                'auditable_type' => Donation::class,
                'auditable_id' => (string) $contribution->getKey(),
                'old_values' => ['status' => 'Pending'],
                'new_values' => ['status' => 'Verified', 'verified_by' => $user->id],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        if ($contribution->pledge_id && $verifyNow) {
            $this->syncPledge($contribution->pledge, $user->id, $request);
        }

        if ($memberId) {
            $this->notifyMemberGivingEvent(
                Member::find($memberId),
                $verifyNow ? 'Contribution recorded and verified' : 'Contribution recorded',
                'A contribution has been recorded in your Petra account. Sign in securely to review the details.'
            );
        }

        return redirect()->route('admin.giving.contributions')->with('success', 'Contribution recorded successfully.');
    }

    public function verify(Request $request, Donation $contribution): RedirectResponse
    {
        abort_unless((bool) config('features.giving'), 404);

        $user = $request->user();
        abort_unless($user && $user->hasGivingPermission('verify_contribution'), 403);

        if ($contribution->isVerified()) {
            return back()->withErrors(['status' => 'This contribution is already verified.']);
        }

        $oldStatus = $contribution->status;

        $validated = $request->validate([
            'bank_match_reference' => ['nullable', 'string', 'max:160'],
            'reconciliation_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $contribution->update([
            'status' => 'Verified',
            'verified_by' => $user->id,
            'verified_at' => now(),
            'processed_at' => now(),
            'bank_match_reference' => $validated['bank_match_reference'] ?? $contribution->bank_match_reference,
            'reconciliation_notes' => $validated['reconciliation_notes'] ?? $contribution->reconciliation_notes,
            'receipt_number' => $contribution->receipt_number ?: 'PTR-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
            'verification_code' => $contribution->verification_code ?: 'VRF-'.strtoupper(Str::random(16)),
        ]);

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'contribution_verified',
            'auditable_type' => Donation::class,
            'auditable_id' => (string) $contribution->getKey(),
            'old_values' => ['status' => $oldStatus],
            'new_values' => [
                'status' => 'Verified',
                'verified_by' => $user->id,
                'receipt_number' => $contribution->receipt_number,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($contribution->pledge) {
            $this->syncPledge($contribution->pledge, $user->id, $request);
        }

        if ($contribution->member) {
            $this->notifyMemberGivingEvent(
                $contribution->member,
                'Contribution verified & receipt available',
                'A contribution in your Petra account has been verified and your official receipt is now available in the portal.'
            );
        }

        return back()->with('success', 'Contribution verified.');
    }

    public function markDisputed(Request $request, Donation $contribution): RedirectResponse
    {
        abort_unless((bool) config('features.giving'), 404);

        $user = $request->user();
        abort_unless($user && $user->hasGivingPermission('verify_contribution'), 403);

        $validated = $request->validate([
            'reconciliation_notes' => ['required', 'string', 'min:5', 'max:1500'],
        ]);

        $oldStatus = $contribution->status;
        $contribution->update([
            'status' => 'Disputed',
            'reconciliation_notes' => $validated['reconciliation_notes'],
        ]);

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'contribution_disputed',
            'auditable_type' => Donation::class,
            'auditable_id' => (string) $contribution->getKey(),
            'old_values' => ['status' => $oldStatus],
            'new_values' => [
                'status' => 'Disputed',
                'reconciliation_notes' => $validated['reconciliation_notes'],
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($contribution->member) {
            $this->notifyMemberGivingEvent(
                $contribution->member,
                'Contribution requires clarification',
                'A contribution in your Petra account requires additional verification details. Sign in securely to review the note.'
            );
        }

        return back()->with('success', 'Contribution marked as Disputed for member clarification.');
    }

    public function correct(Request $request, Donation $contribution): RedirectResponse
    {
        abort_unless((bool) config('features.giving'), 404);

        $user = $request->user();
        abort_unless($user && $user->hasGivingPermission('verify_contribution'), 403);

        $validated = $request->validate([
            'contribution_type' => ['required', Rule::in(Donation::TYPES)],
            'amount' => ['required', 'numeric', 'gt:0'],
            'contribution_date' => ['required', 'date', 'before_or_equal:today'],
            'payment_method' => ['required', Rule::in(Donation::PAYMENT_METHODS)],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $previousValues = [
            'contribution_type' => $contribution->resolvedType(),
            'amount' => (float) $contribution->amount,
            'donation_date' => $contribution->donation_date?->toDateString(),
            'payment_method' => $contribution->payment_method,
        ];

        $history = is_array($contribution->correction_history) ? $contribution->correction_history : [];
        $history[] = [
            'corrected_by' => $user->id,
            'corrected_at' => now()->toISOString(),
            'reason' => $validated['reason'],
            'previous' => $previousValues,
            'updated' => [
                'contribution_type' => $validated['contribution_type'],
                'amount' => round((float) $validated['amount'], 2),
                'donation_date' => $validated['contribution_date'],
                'payment_method' => $validated['payment_method'],
            ],
        ];

        $contribution->update([
            'contribution_type' => $validated['contribution_type'],
            'fund' => $validated['contribution_type'],
            'amount' => round((float) $validated['amount'], 2),
            'donation_date' => $validated['contribution_date'],
            'payment_method' => $validated['payment_method'],
            'correction_history' => $history,
        ]);

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'contribution_corrected',
            'auditable_type' => Donation::class,
            'auditable_id' => (string) $contribution->getKey(),
            'old_values' => $previousValues,
            'new_values' => [
                'contribution_type' => $contribution->contribution_type,
                'amount' => (float) $contribution->amount,
                'donation_date' => $contribution->donation_date?->toDateString(),
                'payment_method' => $contribution->payment_method,
                'reason' => $validated['reason'],
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($contribution->pledge) {
            $this->syncPledge($contribution->pledge, $user->id, $request);
        }

        if ($contribution->member) {
            $this->notifyMemberGivingEvent(
                $contribution->member,
                'Contribution record corrected',
                'A contribution record in your Petra account was updated following a finance review. Sign in securely to view your statement.'
            );
        }

        return back()->with('success', 'Contribution corrected with full audit history.');
    }

    public function reverse(Request $request, Donation $contribution): RedirectResponse
    {
        abort_unless((bool) config('features.giving'), 404);

        $user = $request->user();
        abort_unless($user && $user->hasGivingPermission('reverse_contribution'), 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'confirmed' => ['required', 'accepted'],
        ]);

        if ($contribution->isReversed()) {
            return back()->withErrors(['status' => 'This contribution has already been reversed.']);
        }

        $oldStatus = $contribution->status;

        $contribution->update([
            'status' => 'Reversed',
            'reversed_by' => $user->id,
            'reversed_at' => now(),
            'reversal_reason' => $validated['reason'],
        ]);

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'contribution_reversed',
            'auditable_type' => Donation::class,
            'auditable_id' => (string) $contribution->getKey(),
            'old_values' => ['status' => $oldStatus],
            'new_values' => [
                'status' => 'Reversed',
                'reversed_by' => $user->id,
                'reason' => $validated['reason'],
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($contribution->pledge) {
            $this->syncPledge($contribution->pledge, $user->id, $request);
        }

        if ($contribution->member) {
            $this->notifyMemberGivingEvent(
                $contribution->member,
                'Contribution reversed',
                'A contribution record in your Petra account has been marked as reversed. Sign in securely to review the details.'
            );
        }

        return back()->with('success', 'Contribution reversed and audited.');
    }

    public function resolveDispute(Request $request, ContributionDispute $dispute): RedirectResponse
    {
        abort_unless((bool) config('features.giving'), 404);

        $user = $request->user();
        abort_unless(
            $user && ($user->hasGivingPermission('verify_contribution') || $user->hasGivingPermission('manage_giving_configuration')),
            403
        );

        $validated = $request->validate([
            'status' => ['required', Rule::in(['Under Review', 'Resolved', 'Rejected', 'Closed'])],
            'resolution_summary' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $oldStatus = $dispute->status;

        $dispute->update([
            'status' => $validated['status'],
            'assigned_to' => $user->id,
            'resolution_summary' => $validated['resolution_summary'],
            'resolved_at' => in_array($validated['status'], ['Resolved', 'Rejected', 'Closed'], true) ? now() : null,
        ]);

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'contribution_dispute_resolved',
            'auditable_type' => ContributionDispute::class,
            'auditable_id' => (string) $dispute->getKey(),
            'old_values' => ['status' => $oldStatus],
            'new_values' => [
                'status' => $dispute->status,
                'resolution_summary' => $dispute->resolution_summary,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($dispute->member) {
            $this->notifyMemberGivingEvent(
                $dispute->member,
                'Contribution inquiry updated',
                'Your contribution inquiry status has been updated to '.$dispute->status.'. Sign in securely to view the resolution notes.'
            );
        }

        return back()->with('success', 'Contribution dispute status updated.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        abort_unless((bool) config('features.giving'), 404);

        $user = $request->user();
        abort_unless($user && $user->hasGivingPermission('export_aggregate_report'), 403);

        $reportType = (string) $request->query('type', 'monthly_summary');
        $year = (int) $request->query('year', now()->year);

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'giving_report_exported',
            'auditable_type' => Donation::class,
            'auditable_id' => $reportType,
            'old_values' => null,
            'new_values' => [
                'report_type' => $reportType,
                'year' => $year,
                'currency' => 'NGN',
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $filename = 'petra-giving-'.$reportType.'-'.$year.'.csv';

        return response()->streamDownload(function () use ($reportType, $year) {
            $handle = fopen('php://output', 'w');

            if ($reportType === 'contribution_type_summary') {
                fputcsv($handle, ['Contribution Type', 'Verified Count', 'Amount (NGN)', 'Currency']);
                $groups = Donation::query()
                    ->settled()
                    ->whereYear('donation_date', $year)
                    ->get()
                    ->groupBy(fn (Donation $d) => $d->resolvedType());

                foreach ($groups as $type => $items) {
                    fputcsv($handle, [
                        $type,
                        $items->count(),
                        number_format((float) $items->sum('amount'), 2, '.', ''),
                        'NGN',
                    ]);
                }
            } else {
                fputcsv($handle, ['Month', 'Verified Count', 'Settled Amount (NGN)', 'Pending Amount (NGN)', 'Reversed Amount (NGN)', 'Currency']);
                for ($m = 1; $m <= 12; $m++) {
                    $monthStart = Carbon::create($year, $m, 1)->startOfMonth();
                    $monthEnd = $monthStart->copy()->endOfMonth();

                    $settled = Donation::query()->settled()->whereBetween('donation_date', [$monthStart, $monthEnd]);
                    $pending = Donation::query()->pendingVerification()->whereBetween('donation_date', [$monthStart, $monthEnd]);
                    $reversed = Donation::query()->reversedOrCancelled()->whereBetween('donation_date', [$monthStart, $monthEnd]);

                    fputcsv($handle, [
                        $monthStart->format('Y-m'),
                        (clone $settled)->count(),
                        number_format((float) (clone $settled)->sum('amount'), 2, '.', ''),
                        number_format((float) $pending->sum('amount'), 2, '.', ''),
                        number_format((float) $reversed->sum('amount'), 2, '.', ''),
                        'NGN',
                    ]);
                }
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    protected function serializeAdminContribution(Donation $d, bool $namedMode): array
    {
        $donorDisplay = 'Anonymous Donor';
        $donorAlias = 'ANON';

        if (! $d->is_anonymous) {
            if ($d->member) {
                $donorDisplay = $namedMode ? $d->member->full_name.' ('.$d->member->donor_alias.')' : $d->member->maskedName();
                $donorAlias = $d->member->donor_alias;
            } elseif ($d->externalDonor) {
                $donorDisplay = $namedMode ? $d->externalDonor->full_name.' (External · '.$d->externalDonor->donor_alias.')' : $d->externalDonor->maskedName();
                $donorAlias = $d->externalDonor->donor_alias;
            }
        }

        return [
            'id' => $d->id,
            'donor_display' => $donorDisplay,
            'donor_alias' => $donorAlias,
            'donor_type' => $d->resolvedDonorType(),
            'is_anonymous' => (bool) $d->is_anonymous,
            'contribution_type' => $d->resolvedType(),
            'amount' => round((float) $d->amount, 2),
            'currency' => 'NGN',
            'date' => $d->donation_date?->toDateString(),
            'payment_method' => $d->payment_method ?: 'Other',
            'external_reference' => $d->external_reference,
            'receipt_reference' => $d->receipt_number ?: ($d->external_reference ?: 'Awaiting Verification'),
            'service_name' => $d->service?->name,
            'pledge_title' => $d->pledge?->title,
            'status' => $d->normalizedStatus(),
            'entry_source' => $d->entry_source ?: 'staff_recorded',
            'reversal_reason' => $d->reversal_reason,
            'reconciliation_notes' => $d->reconciliation_notes,
            'correction_count' => is_array($d->correction_history) ? count($d->correction_history) : 0,
        ];
    }

    protected function logNamedDonorAccess(int $userId, Request $request, string $target): void
    {
        foreach (['named_contribution_accessed', 'named_giving_record_accessed', 'named_donor_details_accessed'] as $event) {
            AuditLog::query()->create([
                'user_id' => $userId,
                'event' => $event,
                'auditable_type' => Donation::class,
                'auditable_id' => $target,
                'old_values' => null,
                'new_values' => [
                    'filters' => $request->only('status', 'contribution_type', 'payment_method', 'date_from', 'date_to'),
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }
    }

    protected function applyPrivacyThreshold($groupedCollection, int $threshold): array
    {
        $visible = [];
        $suppressedAmount = 0.0;
        $suppressedCount = 0;

        foreach ($groupedCollection as $label => $items) {
            $distinctContributors = $items->map(function (Donation $d) {
                if ($d->is_anonymous) {
                    return 'anon-'.$d->id;
                }
                if ($d->external_donor_id) {
                    return 'ext-'.$d->external_donor_id;
                }

                return $d->member_id ?: 'anon-'.$d->id;
            })->unique()->count();

            $amount = round((float) $items->sum('amount'), 2);
            $count = $items->count();

            if ($distinctContributors > 0 && $distinctContributors < $threshold) {
                $suppressedAmount += $amount;
                $suppressedCount += $count;
            } else {
                $visible[] = [
                    'label' => (string) $label,
                    'value' => $amount,
                    'count' => $count,
                    'suppressed' => false,
                ];
            }
        }

        if ($suppressedCount > 0) {
            $visible[] = [
                'label' => "Aggregated Small Categories (<{$threshold} contributors)",
                'value' => round($suppressedAmount, 2),
                'count' => $suppressedCount,
                'suppressed' => true,
            ];
        }

        return $visible;
    }

    protected function syncPledge(Pledge $pledge, int $actorId, Request $request): void
    {
        $oldStatus = $pledge->status;
        $pledge->recalculateFromVerifiedPayments();
        $pledge->refresh();

        if ($oldStatus !== 'Fulfilled' && $pledge->status === 'Fulfilled') {
            AuditLog::query()->create([
                'user_id' => $actorId,
                'event' => 'pledge_fulfilled',
                'auditable_type' => Pledge::class,
                'auditable_id' => (string) $pledge->getKey(),
                'old_values' => ['status' => $oldStatus],
                'new_values' => ['status' => 'Fulfilled', 'amount_paid' => (float) $pledge->amount_paid],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            if ($pledge->member) {
                $this->notifyMemberGivingEvent(
                    $pledge->member,
                    'Pledge commitment fulfilled',
                    'Your pledge commitment ("'.$pledge->title.'") in Petra has been fulfilled through verified contributions.'
                );
            }
        }
    }

    protected function notifyMemberGivingEvent(?Member $member, string $title, string $message): void
    {
        if (! $member) {
            return;
        }

        $user = $member->user ?? Member::find($member->id)?->user;
        if (! $user) {
            return;
        }

        InAppNotification::create([
            'recipient_user_id' => $user->id,
            'type' => 'giving',
            'title' => $title,
            'message' => $message,
            'status' => 'unread',
            'priority' => 'normal',
            'action_url' => '/my-giving',
        ]);

        $prefs = $user->resolvedCommunicationPreferences();
        if (($prefs['email'] ?? true) && ($prefs['contribution_recorded'] ?? true)) {
            try {
                Notification::route('mail', $user->email)
                    ->notify(new GivingActivityNotification(
                        eventTitle: $title,
                        safeSummary: $message,
                    ));
            } catch (Throwable) {
                // In-app notification is already persisted; ignore transient mail transport failure
            }
        }
    }
}
