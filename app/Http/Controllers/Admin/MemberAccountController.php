<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Member;
use App\Models\Notification as InAppNotification;
use App\Models\User;
use App\Models\UserInvitation;
use App\Notifications\MemberAccountReadyNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Throwable;

class MemberAccountController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $search = (string) $request->query('search', '');
        $stateFilter = (string) $request->query('state', '');

        $members = Member::query()
            ->with(['user', 'invitations' => fn ($q) => $q->latest('created_at')])
            ->search($search)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->map(function (Member $member) {
                $user = $member->user ?? ($member->email ? User::where('email', strtolower($member->email))->first() : null);
                $latestInvite = $member->invitations->first() ?? ($member->email ? UserInvitation::where('email', strtolower($member->email))->latest('created_at')->first() : null);

                $accountState = 'No Account';
                if ($user) {
                    if ($user->status === 'suspended') {
                        $accountState = 'Suspended';
                    } elseif (! $user->email_verified_at) {
                        $accountState = 'Email Verification Pending';
                    } else {
                        $accountState = 'Active';
                    }
                } elseif ($latestInvite && $latestInvite->status === 'pending' && $latestInvite->expires_at && $latestInvite->expires_at->isFuture()) {
                    $accountState = 'Invitation Pending';
                }

                return [
                    'member_id' => $member->id,
                    'full_name' => $member->full_name,
                    'initials' => $member->initials,
                    'email' => $member->email,
                    'phone' => $member->phone,
                    'member_status' => $member->status,
                    'account_exists' => $user !== null,
                    'account_state' => $accountState,
                    'user' => $user ? [
                        'id' => $user->id,
                        'role' => $user->role,
                        'status' => $user->status,
                        'email_verified_at' => $user->email_verified_at?->toISOString(),
                        'last_login_at' => $user->last_login_at?->toISOString(),
                    ] : null,
                    'invitation' => $latestInvite ? [
                        'id' => $latestInvite->id,
                        'status' => $latestInvite->status,
                        'role' => $latestInvite->role,
                        'last_sent_at' => $latestInvite->last_sent_at?->toISOString(),
                        'expires_at' => $latestInvite->expires_at?->toISOString(),
                        'send_count' => $latestInvite->send_count,
                        'delivery_status' => $latestInvite->delivery_status ?? 'sent',
                        'delivery_error' => $latestInvite->delivery_error,
                    ] : null,
                ];
            });

        if ($stateFilter !== '') {
            $members = $members->filter(fn (array $row) => $row['account_state'] === $stateFilter)->values();
        }

        return Inertia::render('Admin/MemberAccounts/Index', [
            'members' => $members->values(),
            'summary' => [
                'total_members' => Member::count(),
                'active_accounts' => $members->where('account_state', 'Active')->count(),
                'pending_invitations' => $members->where('account_state', 'Invitation Pending')->count(),
                'no_account' => $members->where('account_state', 'No Account')->count(),
                'suspended' => $members->where('account_state', 'Suspended')->count(),
            ],
            'filters' => [
                'search' => $search,
                'state' => $stateFilter,
            ],
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $validated = $request->validate([
            'member_id' => ['required', 'uuid', 'exists:members,id'],
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', Rule::in(['member', 'staff', 'pastor', 'finance', 'admin'])],
            'giving_permissions' => ['nullable', 'array'],
            'giving_permissions.*' => ['string', Rule::in(User::GIVING_PERMISSIONS)],
        ]);

        $member = Member::findOrFail($validated['member_id']);
        $email = strtolower(trim($validated['email']));

        if ($member->user()->exists() || User::query()->where('member_id', $member->id)->exists()) {
            return back()->withErrors(['member_id' => 'This member already has a linked user account.']);
        }

        if (User::query()->where('email', $email)->exists()) {
            return back()->withErrors(['email' => 'A user account already exists for this email address.']);
        }

        if (UserInvitation::query()
            ->where(fn ($q) => $q->where('email', $email)->orWhere('member_id', $member->id))
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->exists()) {
            return back()->withErrors(['email' => 'A pending account invitation already exists for this member.']);
        }

        if ($member->email !== $email) {
            $member->update(['email' => $email]);
        }

        $token = Str::random(64);

        $invitation = UserInvitation::query()->create([
            'member_id' => $member->id,
            'email' => $email,
            'role' => $validated['role'],
            'giving_permissions' => $validated['giving_permissions'] ?? ($validated['role'] === 'member' ? ['view_own_giving', 'generate_statement'] : []),
            'token_hash' => Hash::make($token),
            'status' => 'pending',
            'invited_by' => $request->user()->id,
            'expires_at' => now()->addDays(2),
            'last_sent_at' => null,
            'send_count' => 0,
            'delivery_status' => 'pending',
        ]);

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'event' => 'member_account_created',
            'auditable_type' => Member::class,
            'auditable_id' => (string) $member->getKey(),
            'old_values' => null,
            'new_values' => [
                'member_id' => $member->id,
                'email' => $email,
                'role' => $validated['role'],
                'invitation_id' => $invitation->id,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $delivered = $this->deliverNotification($invitation, $member, $token);

        foreach (['member_invitation_sent', 'member_account_setup_email_sent'] as $auditEvent) {
            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'event' => $delivered ? $auditEvent : 'member_account_setup_email_failed',
                'auditable_type' => UserInvitation::class,
                'auditable_id' => (string) $invitation->getKey(),
                'old_values' => null,
                'new_values' => [
                    'member_id' => $member->id,
                    'email' => $invitation->email,
                    'role' => $invitation->role,
                    'delivery_status' => $invitation->delivery_status,
                    'send_count' => $invitation->send_count,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        if (! $delivered) {
            return back()->with('error', 'Member account invitation was prepared, but email delivery failed. You can safely retry from this screen.');
        }

        return back()->with('success', 'Member account invitation created and sent.');
    }

    public function resend(Request $request, UserInvitation $invitation)
    {
        abort_unless($request->user()?->role === 'admin', 403);

        if ($invitation->status !== 'pending') {
            return back()->withErrors(['invitation' => 'Only pending invitations can be resent.']);
        }

        if ($invitation->last_sent_at && $invitation->last_sent_at->diffInSeconds(now()) < 60) {
            return back()->withErrors(['invitation' => 'Please wait before resending this invitation.']);
        }

        $token = Str::random(64);
        $oldSendCount = $invitation->send_count;

        $invitation->update([
            'token_hash' => Hash::make($token),
            'expires_at' => now()->addDays(2),
            'status' => 'pending',
        ]);

        $member = $invitation->member ?? Member::where('email', $invitation->email)->first();
        $delivered = $this->deliverNotification($invitation, $member, $token);

        foreach (['member_invitation_resent', 'member_account_setup_email_resent'] as $auditEvent) {
            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'event' => $delivered ? $auditEvent : 'member_account_setup_email_failed',
                'auditable_type' => UserInvitation::class,
                'auditable_id' => (string) $invitation->getKey(),
                'old_values' => ['send_count' => $oldSendCount],
                'new_values' => [
                    'send_count' => $invitation->send_count,
                    'delivery_status' => $invitation->delivery_status,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        if (! $delivered) {
            return back()->with('error', 'Email delivery failed while resending the setup link. Please try again later.');
        }

        return back()->with('success', 'Member account setup notification resent.');
    }

    public function revoke(Request $request, UserInvitation $invitation)
    {
        abort_unless($request->user()?->role === 'admin', 403);

        if ($invitation->status !== 'pending') {
            return back()->withErrors(['invitation' => 'Only pending invitations can be revoked.']);
        }

        $invitation->update(['status' => 'revoked']);

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'event' => 'member_invitation_revoked',
            'auditable_type' => UserInvitation::class,
            'auditable_id' => (string) $invitation->getKey(),
            'old_values' => ['status' => 'pending'],
            'new_values' => ['status' => 'revoked'],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Pending member account invitation revoked.');
    }

    protected function deliverNotification(UserInvitation $invitation, ?Member $member, string $token): bool
    {
        try {
            Notification::route('mail', $invitation->email)->notify(
                new MemberAccountReadyNotification(
                    $invitation,
                    $token,
                    $member?->full_name ?? $invitation->email
                )
            );

            $invitation->update([
                'last_sent_at' => now(),
                'send_count' => $invitation->send_count + 1,
                'delivery_status' => 'sent',
                'delivery_error' => null,
            ]);

            if ($member?->user) {
                InAppNotification::create([
                    'recipient_user_id' => $member->user->id,
                    'type' => 'account_invitation',
                    'title' => 'Account invitation sent',
                    'message' => 'Your Petra Church CRM setup invitation has been sent.',
                    'status' => 'unread',
                ]);
            }

            return true;
        } catch (Throwable $exception) {
            Log::warning('Member account setup notification failed to send.', [
                'invitation_id' => $invitation->id,
                'exception_class' => $exception::class,
            ]);

            $invitation->update([
                'delivery_status' => 'failed',
                'delivery_error' => class_basename($exception),
            ]);

            return false;
        }
    }
}
