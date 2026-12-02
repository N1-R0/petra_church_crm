<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Donation;
use App\Models\Member;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        if ($user && $user->isMemberRole()) {
            return redirect()->route('portal.overview');
        }

        $now = now();
        $showDonations = (bool) config('features.giving')
            && $user
            && ($user->hasPermission('view_finance_dashboard') || $user->hasGivingPermission('view_aggregate_giving'));

        $months = collect(range(5, 0))->map(fn ($i) => $now->copy()->subMonths($i)->startOfMonth());
        $membershipTrend = $months->map(fn (Carbon $month) => [
            'label' => $month->format('M'),
            'value' => Member::where('join_date', '<=', $month->copy()->endOfMonth())->count(),
        ]);

        $donationTrend = $showDonations
            ? $months->map(fn (Carbon $month) => [
                'label' => $month->format('M'),
                'value' => (float) Donation::whereBetween('donation_date', [$month, $month->copy()->endOfMonth()])
                    ->settled()
                    ->sum('amount'),
            ])
            : collect();

        $attendance = AttendanceRecord::where('attendance_date', '>=', $now->copy()->subDays(30));
        $activeMembers = Member::where('status', 'active')->count();
        $attendanceRate = $activeMembers > 0
            ? round(($attendance->distinct('member_id')->count('member_id') / $activeMembers) * 100, 1)
            : 0;

        return Inertia::render('Dashboard', [
            'showDonations' => $showDonations,
            'financeOperationalStatus' => ($user && $user->isAdmin())
                ? 'Finance module active (restricted to Finance roles)'
                : null,
            'metrics' => [
                'members' => Member::count(),
                'activeMembers' => $activeMembers,
                'newThisMonth' => Member::whereBetween('join_date', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])->count(),
                'attendanceRate' => $attendanceRate,
                'givingYtd' => $showDonations
                    ? (float) Donation::whereYear('donation_date', $now->year)
                        ->settled()
                        ->sum('amount')
                    : null,
            ],
            'membershipTrend' => $membershipTrend,
            'donationTrend' => $donationTrend,
            'recentMembers' => Member::latest()->limit(5)->get(['id', 'first_name', 'last_name', 'status', 'join_date', 'photo_url']),
            'recentAttendance' => AttendanceRecord::with('member:id,first_name,last_name')
                ->latest('check_in_time')
                ->limit(6)
                ->get(),
        ]);
    }
}
