<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Member;
use App\Models\Notification as InAppNotification;
use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class InvitationController extends Controller
{
    public function acceptForm(string $token)
    {
        $invitation = UserInvitation::query()
            ->with('member:id,first_name,last_name')
            ->where('status', 'pending')
            ->get()
            ->first(function ($candidate) use ($token) {
                return Hash::check($token, $candidate->token_hash);
            });

        if (! $invitation || $invitation->expires_at->isPast()) {
            abort(404, 'Invitation not found or expired.');
        }

        return Inertia::render('Auth/InvitationAccept', [
            'email' => $invitation->email,
            'role' => $invitation->role,
            'defaultName' => $invitation->member?->full_name ?? '',
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $invitation = UserInvitation::query()->where('status', 'pending')->get()->first(function ($candidate) use ($token) {
            return Hash::check($token, $candidate->token_hash);
        });

        if (! $invitation || $invitation->expires_at->isPast() || $invitation->status !== 'pending') {
            throw ValidationException::withMessages(['token' => 'This invitation is no longer valid.']);
        }

        if (User::query()->where('email', $invitation->email)->exists()) {
            throw ValidationException::withMessages(['email' => 'A user account already exists for this email.']);
        }

        $memberId = $invitation->member_id;
        if (! $memberId) {
            $matchingMember = Member::whereRaw('LOWER(email) = ?', [strtolower($invitation->email)])->first();
            $memberId = $matchingMember?->id;
        }

        $user = User::query()->create([
            'member_id' => $memberId,
            'name' => $validated['name'],
            'email' => $invitation->email,
            'password' => $validated['password'],
            'role' => $invitation->role,
            'giving_permissions' => $invitation->giving_permissions,
            'status' => 'active',
            'email_verified_at' => now(),
            'last_login_at' => now(),
        ]);

        $invitation->update([
            'status' => 'accepted',
            'accepted_at' => now(),
        ]);

        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'account_activated',
            'auditable_type' => User::class,
            'auditable_id' => (string) $user->getKey(),
            'old_values' => ['invitation_id' => $invitation->id],
            'new_values' => ['email' => $user->email, 'role' => $user->role, 'member_id' => $user->member_id],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        InAppNotification::create([
            'recipient_user_id' => $user->id,
            'type' => 'account_activated',
            'title' => 'Welcome to Petra Church CRM',
            'message' => 'Your account has been activated. You can now access your workspace securely.',
            'status' => 'unread',
            'action_url' => $user->role === 'member' ? '/portal' : '/dashboard',
        ]);

        auth()->login($user);

        return redirect()->to($user->role === 'member' ? '/portal' : route('dashboard'));
    }
}
