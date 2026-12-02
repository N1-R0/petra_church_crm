<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\GivingAdministrationController;
use App\Http\Controllers\Admin\MemberAccountController;
use App\Http\Controllers\Admin\UserAdministrationController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\CommunicationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MemberActivityController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MemberGivingController;
use App\Http\Controllers\OutreachController;
use App\Http\Controllers\PastoralCareController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\PublicCheckInController;
use App\Http\Controllers\PublicConnectController;
use App\Http\Controllers\PublicOutreachController;
use App\Http\Controllers\SchedulerController;
use App\Models\ContributionDispute;
use App\Models\Donation;
use App\Models\Notification as InAppNotification;
use App\Models\OutreachContact;
use App\Models\OutreachSession;
use App\Models\Pledge;
use App\Models\PrayerRequest;
use App\Models\Testimony;
use App\Models\UserInvitation;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::bind('invitation', function (string $value): UserInvitation {
    if (! Str::isUuid($value)) {
        abort(404);
    }

    return UserInvitation::query()->whereKey($value)->firstOrFail();
});

Route::bind('contribution', function (string $value): Donation {
    if (! Str::isUuid($value)) {
        abort(404);
    }

    return Donation::query()->whereKey($value)->firstOrFail();
});

Route::bind('pledge', function (string $value): Pledge {
    if (! Str::isUuid($value)) {
        abort(404);
    }

    return Pledge::query()->whereKey($value)->firstOrFail();
});

Route::bind('dispute', function (string $value): ContributionDispute {
    if (! Str::isUuid($value)) {
        abort(404);
    }

    return ContributionDispute::query()->whereKey($value)->firstOrFail();
});

Route::bind('notification', function (string $value): InAppNotification {
    if (! Str::isUuid($value)) {
        abort(404);
    }

    return InAppNotification::query()->whereKey($value)->firstOrFail();
});

Route::bind('outreachSession', function (string $value): OutreachSession {
    if (! Str::isUuid($value)) {
        abort(404);
    }

    return OutreachSession::query()->whereKey($value)->firstOrFail();
});

Route::bind('outreachContact', function (string $value): OutreachContact {
    if (! Str::isUuid($value)) {
        abort(404);
    }

    return OutreachContact::query()->whereKey($value)->firstOrFail();
});

Route::bind('prayerRequest', function (string $value): PrayerRequest {
    if (! Str::isUuid($value)) {
        abort(404);
    }

    return PrayerRequest::query()->whereKey($value)->firstOrFail();
});

Route::bind('testimony', function (string $value): Testimony {
    if (! Str::isUuid($value)) {
        abort(404);
    }

    return Testimony::query()->whereKey($value)->firstOrFail();
});

Route::get('/health', fn () => response()->json([
    'status' => 'ok',
    'service' => 'Petra Church CRM',
    'application' => 'Petra Church CRM',
]))->name('health');

Route::get('/internal/cron/schedule', SchedulerController::class)
    ->middleware('throttle:6,1')
    ->name('internal.cron.schedule');

// Public policy pages are linked from the public Check-In, Connect, and Outreach flows.
Route::get('/privacy', [PrivacyController::class, 'showPrivacy'])->name('privacy');
Route::get('/terms', [PrivacyController::class, 'showTerms'])->name('terms');

// Permanent Public Outreach URL (Phase 4 & Phase 8)
Route::get('/outreach', [PublicOutreachController::class, 'show'])->middleware('feature:outreach')->name('outreach.public.show');
Route::post('/outreach', [PublicOutreachController::class, 'store'])->middleware(['feature:outreach', 'throttle:15,1'])->name('outreach.public.store');

// Permanent Unified Public Connect URL (Prayer Request, Testimony, Pastoral Follow-Up)
Route::get('/connect', [PublicConnectController::class, 'show'])->name('connect.public.show');
Route::post('/connect', [PublicConnectController::class, 'store'])->middleware('throttle:15,1')->name('connect.public.store');

Route::get('/verify-receipt/{code}', [MemberGivingController::class, 'verifyReceiptPublic'])
    ->middleware('giving')
    ->name('receipt.verify.public');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:6,1');
    Route::get('/login/otp', [AuthenticatedSessionController::class, 'otpChallenge'])->name('login.otp');
    Route::post('/login/otp', [AuthenticatedSessionController::class, 'verifyOtp'])->middleware('throttle:10,1')->name('login.otp.verify');
    Route::post('/login/otp/resend', [AuthenticatedSessionController::class, 'resendOtp'])->middleware('throttle:3,1')->name('login.otp.resend');

    Route::get('/forgot-password', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLinkEmail'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:6,1')->name('password.update');

    Route::get('/register', fn () => abort(403, 'Registration is invitation-only.'))->name('register');
    Route::post('/register', fn () => abort(403, 'Registration is invitation-only.'));

    Route::get('/accept-invitation/{token}', [InvitationController::class, 'acceptForm'])->name('invitation.accept');
    Route::post('/accept-invitation/{token}', [InvitationController::class, 'accept'])->name('invitation.accept.store');
    Route::get('/invitations/{token}', [InvitationController::class, 'acceptForm'])->name('invitations.show');
    Route::post('/invitations/{token}/accept', [InvitationController::class, 'accept'])->name('invitations.accept');
});

Route::get('/check-in/{token}', [PublicCheckInController::class, 'show'])->name('check-in.show');
Route::get('/check-in/{token}/members', [PublicCheckInController::class, 'search'])->middleware('throttle:30,1')->name('check-in.search');
Route::post('/check-in/{token}', [PublicCheckInController::class, 'checkIn'])->middleware('throttle:10,1')->name('check-in.store');
Route::post('/check-in/{token}/register', [PublicCheckInController::class, 'register'])->middleware('throttle:5,1')->name('check-in.register');

Route::middleware('auth')->group(function () {
    Route::redirect('/', '/dashboard');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/privacy/acknowledge', [PrivacyController::class, 'acknowledge'])->name('privacy.acknowledge');

    // Member Portal & Self-Service Routes
    Route::get('/portal', [MemberGivingController::class, 'portal'])->name('portal.overview');
    Route::patch('/portal/profile', [MemberGivingController::class, 'updateSelfProfile'])->name('portal.profile.update');
    Route::patch('/portal/preferences', [MemberGivingController::class, 'updatePreferences'])->name('portal.preferences.update');
    Route::post('/portal/privacy-requests', [MemberGivingController::class, 'storePrivacyOrCorrectionRequest'])->name('portal.privacy-requests.store');
    Route::post('/portal/notifications/{notification}/read', [MemberGivingController::class, 'markNotificationRead'])->name('portal.notifications.read');

    // Member Personal Giving Routes (Guarded by Giving Feature Flag + Authorization)
    Route::middleware('giving')->group(function () {
        Route::get('/my-giving', [MemberGivingController::class, 'index'])->name('my-giving.index');
        Route::get('/my-pledges', [MemberGivingController::class, 'index'])->name('my-pledges.index');
        Route::get('/my-giving/report', [MemberGivingController::class, 'reportForm'])->name('my-giving.report.create');
        Route::post('/my-giving/report', [MemberGivingController::class, 'storeSelfReported'])->name('my-giving.report.store');
        Route::match(['post', 'patch'], '/my-giving/report/{contribution}', [MemberGivingController::class, 'updateSelfReported'])->name('my-giving.report.update');
        Route::post('/my-giving/report/{contribution}/cancel', [MemberGivingController::class, 'cancelSelfReported'])->name('my-giving.report.cancel');
        Route::get('/my-giving/statement', [MemberGivingController::class, 'statement'])->name('my-giving.statement');
        Route::get('/my-giving/receipts/{contribution}', [MemberGivingController::class, 'receipt'])->name('my-giving.receipt');
        Route::post('/my-giving/pledges', [MemberGivingController::class, 'storePledge'])->name('my-giving.pledges.store');
        Route::post('/my-giving/pledges/{pledge}/cancel', [MemberGivingController::class, 'cancelPledge'])->name('my-giving.pledges.cancel');
        Route::post('/my-giving/disputes', [MemberGivingController::class, 'storeDispute'])->name('my-giving.disputes.store');
    });

    // Dedicated Finance Portal Routes (Guarded by Giving + Finance Portal Feature Flag + Strict Finance Permissions)
    Route::middleware(['giving', 'feature:finance_portal'])->prefix('finance')->group(function () {
        Route::get('/', [GivingAdministrationController::class, 'dashboard'])->name('finance.overview');
        Route::get('/contributions', [GivingAdministrationController::class, 'contributions'])->name('finance.contributions');
        Route::get('/pending', [GivingAdministrationController::class, 'reconciliation'])->name('finance.pending');
        Route::get('/reconciliation', [GivingAdministrationController::class, 'reconciliation'])->name('finance.reconciliation');
        Route::get('/pledges', [GivingAdministrationController::class, 'contributions'])->name('finance.pledges');
        Route::get('/reports', [GivingAdministrationController::class, 'dashboard'])->name('finance.reports');
        Route::get('/settings', [GivingAdministrationController::class, 'dashboard'])->name('finance.settings');
        Route::get('/contributions/create', [GivingAdministrationController::class, 'create'])->name('finance.contributions.create');
        Route::post('/contributions', [GivingAdministrationController::class, 'store'])->name('finance.contributions.store');
        Route::post('/contributions/{contribution}/verify', [GivingAdministrationController::class, 'verify'])->name('finance.contributions.verify');
        Route::post('/contributions/{contribution}/dispute', [GivingAdministrationController::class, 'markDisputed'])->name('finance.contributions.dispute');
        Route::match(['post', 'patch'], '/contributions/{contribution}/correct', [GivingAdministrationController::class, 'correct'])->name('finance.contributions.correct');
        Route::post('/contributions/{contribution}/reverse', [GivingAdministrationController::class, 'reverse'])->name('finance.contributions.reverse');
        Route::match(['post', 'patch'], '/disputes/{dispute}/resolve', [GivingAdministrationController::class, 'resolveDispute'])->name('finance.disputes.resolve');
        Route::get('/export', [GivingAdministrationController::class, 'exportCsv'])->name('finance.export');
    });

    // Authorized Church Administration Giving Routes (kept for backward compatibility, same strict Finance permissions)
    Route::middleware(['giving', 'feature:finance_portal'])->prefix('admin/giving')->group(function () {
        Route::get('/', [GivingAdministrationController::class, 'dashboard'])->name('admin.giving.dashboard');
        Route::get('/contributions', [GivingAdministrationController::class, 'contributions'])->name('admin.giving.contributions');
        Route::get('/pledges', [GivingAdministrationController::class, 'contributions'])->name('admin.giving.pledges');
        Route::get('/reconciliation', [GivingAdministrationController::class, 'reconciliation'])->name('admin.giving.reconciliation');
        Route::get('/contributions/create', [GivingAdministrationController::class, 'create'])->name('admin.giving.contributions.create');
        Route::post('/contributions', [GivingAdministrationController::class, 'store'])->name('admin.giving.contributions.store');
        Route::post('/contributions/{contribution}/verify', [GivingAdministrationController::class, 'verify'])->name('admin.giving.contributions.verify');
        Route::post('/contributions/{contribution}/dispute', [GivingAdministrationController::class, 'markDisputed'])->name('admin.giving.contributions.dispute');
        Route::match(['post', 'patch'], '/contributions/{contribution}/correct', [GivingAdministrationController::class, 'correct'])->name('admin.giving.contributions.correct');
        Route::post('/contributions/{contribution}/reverse', [GivingAdministrationController::class, 'reverse'])->name('admin.giving.contributions.reverse');
        Route::match(['post', 'patch'], '/disputes/{dispute}', [GivingAdministrationController::class, 'resolveDispute'])->name('admin.giving.disputes.patch');
        Route::match(['post', 'patch'], '/disputes/{dispute}/resolve', [GivingAdministrationController::class, 'resolveDispute'])->name('admin.giving.disputes.resolve');
        Route::get('/export', [GivingAdministrationController::class, 'exportCsv'])->name('admin.giving.export');
    });

    // Authorized Pastoral Care, Prayer Requests & Testimonies Routes
    Route::prefix('pastoral')->group(function () {
        Route::get('/prayers', [PastoralCareController::class, 'prayers'])->name('pastoral.prayers');
        Route::get('/assigned', [PastoralCareController::class, 'assignedToMe'])->name('pastoral.assigned');
        Route::get('/follow-ups', [PastoralCareController::class, 'followUpsDue'])->name('pastoral.followups');
        Route::match(['post', 'patch'], '/prayers/{prayerRequest}', [PastoralCareController::class, 'updatePrayer'])->name('pastoral.prayers.update');
        Route::get('/prayers/export', [PastoralCareController::class, 'exportPrayers'])->name('pastoral.prayers.export');
        Route::get('/testimonies', [PastoralCareController::class, 'testimonies'])->name('pastoral.testimonies');
        Route::match(['post', 'patch'], '/testimonies/{testimony}/review', [PastoralCareController::class, 'reviewTestimony'])->name('pastoral.testimonies.review');
        Route::get('/testimonies/export', [PastoralCareController::class, 'exportTestimonies'])->name('pastoral.testimonies.export');
    });

    // Authorized Evangelism & Outreach Routes
    Route::middleware('feature:outreach')->group(function () {
        Route::get('/outreach/manage', [OutreachController::class, 'index'])->name('outreach.index');
        Route::get('/outreach/dashboard', [OutreachController::class, 'index'])->name('outreach.dashboard');
        Route::get('/outreach/sessions', [OutreachController::class, 'sessions'])->name('outreach.sessions.index');
        Route::get('/outreach/field-capture', [OutreachController::class, 'fieldCapture'])->name('outreach.field-capture');
        Route::post('/outreach/field-capture', [OutreachController::class, 'storeFieldCapture'])->name('outreach.field-capture.store');
        Route::get('/outreach/contacts', [OutreachController::class, 'contacts'])->name('outreach.contacts.index');
        Route::get('/outreach/contacts/{outreachContact}', [OutreachController::class, 'showContact'])->name('outreach.contacts.show');
        Route::get('/outreach/follow-ups', [OutreachController::class, 'followUps'])->name('outreach.followups.index');
        Route::get('/admin/outreach', [OutreachController::class, 'index'])->name('admin.outreach.index');
        Route::post('/outreach/sessions', [OutreachController::class, 'storeSession'])->name('outreach.sessions.store');
        Route::match(['post', 'patch'], '/outreach/sessions/{outreachSession}', [OutreachController::class, 'updateSession'])->name('outreach.sessions.update');
        Route::post('/outreach/sessions/{outreachSession}/duplicate', [OutreachController::class, 'duplicateSession'])->name('outreach.sessions.duplicate');
        Route::post('/outreach/contacts/{outreachContact}/encounters', [OutreachController::class, 'storeEncounter'])->name('outreach.contacts.encounters.store');
        Route::post('/outreach/contacts/{outreachContact}/link', [OutreachController::class, 'linkContact'])->name('outreach.contacts.link');
        Route::post('/outreach/contacts/{outreachContact}/assign', [OutreachController::class, 'assignFollowUp'])->name('outreach.contacts.assign');
        Route::match(['post', 'patch'], '/outreach/contacts/{outreachContact}/status', [OutreachController::class, 'updateStatus'])->name('outreach.contacts.status');
        Route::match(['post', 'patch'], '/outreach/contacts/{outreachContact}/consent', [OutreachController::class, 'updateConsent'])->name('outreach.contacts.consent');
        Route::post('/outreach/contacts/{outreachContact}/convert', [OutreachController::class, 'convertToMember'])->name('outreach.contacts.convert');
        Route::match(['post', 'patch'], '/outreach/prayer-requests/{prayerRequest}', [OutreachController::class, 'assignPrayerRequest'])->name('outreach.prayers.assign');
        Route::post('/outreach/campaigns', [OutreachController::class, 'sendPromotionalCampaign'])->name('outreach.campaigns.send');
    });

    Route::resource('members', MemberController::class);
    Route::get('/members/{member}/photo', [MemberController::class, 'showPhoto'])->name('members.photo.show');
    Route::post('/members/{member}/photo', [MemberController::class, 'updatePhoto'])->name('members.photo.update');
    Route::post('/members/{member}/donations', [MemberActivityController::class, 'donation'])->middleware('giving')->name('members.donations.store');
    Route::post('/members/{member}/communications', [MemberActivityController::class, 'communication'])->name('members.communications.store');
    Route::post('/members/{member}/pastoral-notes', [MemberActivityController::class, 'pastoralNote'])->name('members.pastoral-notes.store');

    Route::middleware('permission:manage_users')->prefix('admin')->group(function () {
        Route::get('/users', [UserAdministrationController::class, 'index'])->name('admin.users.index');
        Route::post('/users/invitations', [UserAdministrationController::class, 'storeInvitation'])->name('admin.users.invitations.store');
        Route::post('/users/invite', [UserAdministrationController::class, 'storeInvitation'])->name('admin.users.invite');
        Route::post('/users/invitations/{invitation}/resend', [UserAdministrationController::class, 'resendInvitation'])->name('admin.users.invitations.resend');
        Route::post('/users/{invitation}/resend', [UserAdministrationController::class, 'resendInvitation'])->name('admin.users.resend');
        Route::delete('/users/invitations/{invitation}', [UserAdministrationController::class, 'revokeInvitation'])->name('admin.users.invitations.destroy');
        Route::post('/users/{invitation}/revoke', [UserAdministrationController::class, 'revokeInvitation'])->name('admin.users.revoke');
        Route::patch('/users/{user}/role', [UserAdministrationController::class, 'updateRole'])->name('admin.users.role');
        Route::patch('/users/{user}/permissions', [UserAdministrationController::class, 'updatePermissions'])->name('admin.users.permissions');
        Route::patch('/users/{user}/status', [UserAdministrationController::class, 'updateStatus'])->name('admin.users.status');
        Route::post('/users/{user}/suspend', [UserAdministrationController::class, 'suspend'])->name('admin.users.suspend');
        Route::post('/users/{user}/reactivate', [UserAdministrationController::class, 'reactivate'])->name('admin.users.reactivate');

        Route::get('/member-accounts', [MemberAccountController::class, 'index'])->name('admin.member-accounts.index');
        Route::post('/member-accounts', [MemberAccountController::class, 'store'])->name('admin.member-accounts.store');
        Route::post('/member-accounts/{invitation}/resend', [MemberAccountController::class, 'resend'])->name('admin.member-accounts.resend');
        Route::match(['delete', 'post'], '/member-accounts/{invitation}/revoke', [MemberAccountController::class, 'revoke'])->name('admin.member-accounts.revoke');

        Route::get('/audit-log', [AuditLogController::class, 'index'])->name('admin.audit-log.index');
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit-logs.index');
    });

    Route::middleware('role:admin,staff,pastor,secretariat')->group(function () {
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
        Route::get('/attendance/{session}', [AttendanceController::class, 'show'])->name('attendance.show');
        Route::patch('/attendance/{session}/status', [AttendanceController::class, 'status'])->name('attendance.status');

        Route::get('/communications', [CommunicationController::class, 'index'])->name('communications.index');
        Route::post('/communications', [CommunicationController::class, 'store'])->name('communications.store');
    });
});
