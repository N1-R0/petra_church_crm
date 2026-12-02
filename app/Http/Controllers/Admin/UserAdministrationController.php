<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\UserInvitationMail;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserInvitation;
use App\Services\PermissionRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Throwable;

class UserAdministrationController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->hasPermission('manage_users'), 403);

        $query = User::query()
            ->with('member:id,first_name,last_name')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search');
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('role'), function ($query) use ($request) {
                $query->where('role', $request->role);
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            });

        $users = $query
            ->orderByDesc('created_at')
            ->get()
            ->map(function (User $user) {
                return [
                    'id' => $user->id,
                    'member_id' => $user->member_id,
                    'member_name' => $user->member?->full_name,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'giving_permissions' => $user->explicitGivingPermissions(),
                    'effective_giving_permissions' => $user->effectiveGivingPermissions(),
                    'status' => $user->status,
                    'last_login_at' => $user->last_login_at?->toISOString(),
                    'created_at' => $user->created_at?->toISOString(),
                    'email_verified_at' => $user->email_verified_at?->toISOString(),
                ];
            })
            ->values();

        $invitations = UserInvitation::query()
            ->with(['invitedByUser:id,name,email', 'member:id,first_name,last_name'])
            ->orderByDesc('created_at')
            ->get()
            ->map(function (UserInvitation $invitation) {
                return [
                    'id' => $invitation->id,
                    'member_id' => $invitation->member_id,
                    'member_name' => $invitation->member?->full_name,
                    'email' => $invitation->email,
                    'role' => $invitation->role,
                    'status' => $invitation->status,
                    'delivery_status' => $invitation->delivery_status ?? 'delivered',
                    'invited_by' => $invitation->invitedByUser ? [
                        'id' => $invitation->invitedByUser->id,
                        'name' => $invitation->invitedByUser->name,
                        'email' => $invitation->invitedByUser->email,
                    ] : null,
                    'last_sent_at' => $invitation->last_sent_at?->toISOString(),
                    'expires_at' => $invitation->expires_at?->toISOString(),
                    'send_count' => $invitation->send_count,
                    'accepted_at' => $invitation->accepted_at?->toISOString(),
                    'revoked_at' => $invitation->revoked_at?->toISOString(),
                    'created_at' => $invitation->created_at?->toISOString(),
                ];
            })
            ->values();

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'invitations' => $invitations,
            'availableRoles' => PermissionRegistry::ROLES,
            'permissionGroups' => PermissionRegistry::PERMISSION_GROUPS,
            'availableGivingPermissions' => array_values(array_unique(array_merge(User::GIVING_PERMISSIONS, PermissionRegistry::allPermissions()))),
            'summary' => [
                'total' => User::query()->count(),
                'active' => User::query()->where('status', 'active')->count(),
                'pending' => UserInvitation::query()->where('status', 'pending')->count(),
                'suspended' => User::query()->where('status', 'suspended')->count(),
            ],
            'filters' => [
                'search' => (string) $request->query('search', ''),
                'role' => (string) $request->query('role', ''),
                'status' => (string) $request->query('status', ''),
            ],
        ]);
    }

    public function storeInvitation(Request $request)
    {
        abort_unless($request->user()?->hasPermission('manage_users'), 403);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', Rule::in(User::ROLES)],
            'member_id' => ['nullable', 'uuid', 'exists:members,id'],
            'giving_permissions' => ['nullable', 'array'],
            'giving_permissions.*' => ['string', Rule::in(User::GIVING_PERMISSIONS)],
        ]);

        $email = strtolower(trim($validated['email']));

        if (User::query()->where('email', $email)->exists()) {
            return back()->withErrors(['email' => 'A user account already exists for this email.']);
        }

        if (UserInvitation::query()->where('email', $email)->where('status', 'pending')->where('expires_at', '>', now())->exists()) {
            return back()->withErrors(['email' => 'A pending invitation already exists for this email.']);
        }

        $token = Str::random(64);
        $invitation = UserInvitation::query()->create([
            'member_id' => $validated['member_id'] ?? null,
            'email' => $email,
            'role' => $validated['role'],
            'giving_permissions' => $validated['giving_permissions'] ?? [],
            'token_hash' => Hash::make($token),
            'status' => 'pending',
            'invited_by' => $request->user()->id,
            'expires_at' => now()->addDays(2),
            'last_sent_at' => null,
            'send_count' => 0,
            'delivery_status' => 'pending',
        ]);

        $sent = $this->sendInvitationEmail($invitation, $token);

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'event' => 'user_invited',
            'auditable_type' => UserInvitation::class,
            'auditable_id' => (string) $invitation->getKey(),
            'old_values' => null,
            'new_values' => [
                'email' => $invitation->email,
                'role' => $invitation->role,
                'status' => $invitation->status,
                'delivery_status' => $invitation->delivery_status,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if (! $sent) {
            return back()->with('error', 'Invitation saved, but email delivery failed. You can retry sending from Pending Invites.');
        }

        return back()->with('success', 'Invitation created.');
    }

    public function resendInvitation(Request $request, UserInvitation $invitation)
    {
        abort_unless($request->user()?->hasPermission('manage_users'), 403);

        if ($invitation->status !== 'pending') {
            return back()->withErrors(['invitation' => 'Only pending invitations can be resent.']);
        }

        if ($invitation->last_sent_at && $invitation->last_sent_at->diffInSeconds(now()) < 60) {
            return back()->withErrors(['invitation' => 'Please wait before resending this invitation.']);
        }

        $token = Str::random(64);
        $oldSendCount = max(0, $invitation->getOriginal('send_count') ?? 0);

        $invitation->update([
            'token_hash' => Hash::make($token),
            'expires_at' => now()->addDays(2),
            'status' => 'pending',
        ]);

        $sent = $this->sendInvitationEmail($invitation, $token);

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'event' => 'invitation_resent',
            'auditable_type' => UserInvitation::class,
            'auditable_id' => (string) $invitation->getKey(),
            'old_values' => ['send_count' => $oldSendCount],
            'new_values' => [
                'send_count' => $invitation->fresh()->send_count,
                'status' => $invitation->fresh()->status,
                'delivery_status' => $invitation->fresh()->delivery_status,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if (! $sent) {
            return back()->with('error', 'Failed to deliver invitation email. Please retry shortly.');
        }

        return back()->with('success', 'Invitation resent.');
    }

    public function revokeInvitation(Request $request, UserInvitation $invitation)
    {
        abort_unless($request->user()?->hasPermission('manage_users'), 403);

        $invitation->update([
            'status' => 'revoked',
            'revoked_at' => now(),
        ]);

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'event' => 'invitation_revoked',
            'auditable_type' => UserInvitation::class,
            'auditable_id' => (string) $invitation->getKey(),
            'old_values' => ['status' => $invitation->getOriginal('status')],
            'new_values' => ['status' => 'revoked'],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'Invitation revoked.');
    }

    public function updateRole(Request $request, User $user)
    {
        abort_unless($request->user()?->hasPermission('manage_users'), 403);

        $allPerms = array_values(array_unique(array_merge(User::GIVING_PERMISSIONS, PermissionRegistry::allPermissions())));
        $validated = $request->validate([
            'role' => ['required', Rule::in(User::ROLES)],
            'giving_permissions' => ['nullable', 'array'],
            'giving_permissions.*' => ['string', Rule::in($allPerms)],
        ]);

        $role = PermissionRegistry::canonicalRole($validated['role']);
        $activeAdminsCount = User::query()
            ->whereIn('role', ['general_admin', 'admin'])
            ->where('status', 'active')
            ->count();

        if ($user->isAdmin() && $role !== 'general_admin' && $activeAdminsCount <= 1) {
            return back()->withErrors(['role' => 'The final active administrator cannot be demoted.']);
        }

        $previous = $user->role;
        $previousPermissions = $user->explicitGivingPermissions();

        $updates = ['role' => $role];
        if (array_key_exists('giving_permissions', $validated)) {
            $nextPerms = array_values(array_unique($validated['giving_permissions'] ?? []));
            $updates['giving_permissions'] = $nextPerms;
            if (Schema::hasColumn('users', 'permissions')) {
                $updates['permissions'] = $nextPerms;
            }
        }

        $user->update($updates);

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'event' => 'user_role_changed',
            'auditable_type' => User::class,
            'auditable_id' => (string) $user->getKey(),
            'old_values' => ['role' => $previous, 'giving_permissions' => $previousPermissions],
            'new_values' => ['role' => $role, 'giving_permissions' => $user->explicitGivingPermissions()],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'User role and permissions updated.');
    }

    public function updatePermissions(Request $request, User $user)
    {
        abort_unless($request->user()?->hasPermission('manage_users') || $request->user()?->hasPermission('manage_roles'), 403);

        $allPerms = array_values(array_unique(array_merge(User::GIVING_PERMISSIONS, PermissionRegistry::allPermissions())));
        $validated = $request->validate([
            'giving_permissions' => ['present', 'array'],
            'giving_permissions.*' => ['string', Rule::in($allPerms)],
        ]);

        $previous = $user->explicitGivingPermissions();
        $next = array_values(array_unique($validated['giving_permissions']));

        $updates = ['giving_permissions' => $next];
        if (Schema::hasColumn('users', 'permissions')) {
            $updates['permissions'] = $next;
        }

        $user->update($updates);

        $added = array_values(array_diff($next, $previous));
        $removed = array_values(array_diff($previous, $next));

        if ($added !== []) {
            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'event' => 'permission_granted',
                'auditable_type' => User::class,
                'auditable_id' => (string) $user->getKey(),
                'old_values' => ['permissions' => $previous],
                'new_values' => ['granted' => $added],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        if ($removed !== []) {
            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'event' => 'permission_revoked',
                'auditable_type' => User::class,
                'auditable_id' => (string) $user->getKey(),
                'old_values' => ['permissions' => $previous],
                'new_values' => ['revoked' => $removed],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        return back()->with('success', 'Permissions updated.');
    }

    public function updateStatus(Request $request, User $user)
    {
        abort_unless($request->user()?->hasPermission('manage_users'), 403);

        $status = $request->validate(['status' => ['required', Rule::in(['active', 'suspended'])]])['status'];

        $activeAdminsCount = User::query()
            ->whereIn('role', ['general_admin', 'admin'])
            ->where('status', 'active')
            ->count();

        if ($user->isAdmin() && $status === 'suspended' && $activeAdminsCount <= 1) {
            return back()->withErrors(['status' => 'The final active administrator cannot be suspended.']);
        }

        $oldStatus = $user->status;
        $user->update(['status' => $status]);

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'event' => $status === 'suspended' ? 'user_suspended' : 'user_reactivated',
            'auditable_type' => User::class,
            'auditable_id' => (string) $user->getKey(),
            'old_values' => ['status' => $oldStatus],
            'new_values' => ['status' => $status],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', $status === 'suspended' ? 'User suspended.' : 'User reactivated.');
    }

    public function suspend(Request $request, User $user)
    {
        return $this->updateStatus($request->merge(['status' => 'suspended']), $user);
    }

    public function reactivate(Request $request, User $user)
    {
        return $this->updateStatus($request->merge(['status' => 'active']), $user);
    }

    protected function sendInvitationEmail(UserInvitation $invitation, string $token): bool
    {
        try {
            Mail::to($invitation->email)->send(new UserInvitationMail($invitation, $token));

            $invitation->update([
                'last_sent_at' => now(),
                'send_count' => $invitation->send_count + 1,
                'delivery_status' => 'delivered',
                'delivery_error' => null,
            ]);

            return true;
        } catch (Throwable $exception) {
            Log::warning('User invitation email failed to send.', [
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
