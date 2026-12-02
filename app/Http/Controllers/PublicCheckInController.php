<?php

namespace App\Http\Controllers;

use App\Events\FirstTimeAttendeeRegistered;
use App\Models\AttendanceRecord;
use App\Models\DevotionSession;
use App\Models\Member;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class PublicCheckInController extends Controller
{
    public function show(string $token): Response
    {
        $session = DevotionSession::query()->where('qr_token', $token)->firstOrFail();

        return Inertia::render('Public/CheckIn', [
            'session' => $session->only('name', 'session_date', 'start_time', 'end_time', 'location', 'status', 'qr_token'),
        ]);
    }

    public function search(Request $request, string $token): JsonResponse
    {
        $this->openSession($token);
        $request->validate(['q' => 'required|string|min:2|max:100']);

        $members = Member::query()
            ->whereIn('status', ['new', 'active'])
            ->search((string) $request->string('q'))
            ->limit(8)
            ->get()
            ->map(fn (Member $member) => [
                'id' => $member->id,
                'name' => $member->full_name,
                'initials' => $member->initials,
                'email' => $this->maskEmail($member->email),
            ]);

        return response()->json(['members' => $members]);
    }

    public function checkIn(Request $request, string $token): RedirectResponse
    {
        $session = $this->openSession($token);
        $data = $request->validate(['member_id' => 'required|uuid|exists:members,id']);
        $member = Member::query()->findOrFail($data['member_id']);
        $created = $this->record($session, $member, 'member');

        // Existing-member attendance is intentionally notification-free. A single
        // consolidated report is sent only when the session is closed.
        return back()->with(
            $created ? 'success' : 'error',
            $created ? 'You are checked in. Welcome!' : 'You were already checked in for this session.',
        );
    }

    public function register(Request $request, string $token): RedirectResponse
    {
        $session = $this->openSession($token);
        $data = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email:rfc|max:255|unique:members,email',
            'phone' => 'nullable|string|max:40',
            'address' => 'required|string|max:255',
            'age' => 'required|integer|min:1|max:120',
            'gender' => ['required', Rule::in(['female', 'male', 'non_binary', 'prefer_not_to_say'])],
        ]);

        $member = DB::transaction(function () use ($data, $session): Member {
            $member = Member::query()->create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'],
                'date_of_birth' => now()->subYears((int) $data['age'])->startOfYear(),
                'gender' => $data['gender'],
                'join_date' => today(),
                'status' => 'new',
                'role' => 'member',
            ]);

            if (! $this->record($session, $member, 'first_time')) {
                throw new RuntimeException('The first-time attendee could not be checked in.');
            }

            return $member;
        });

        // Dispatch only after the transaction above has committed. This prevents
        // welcome or operations mail for a registration that was rolled back.
        FirstTimeAttendeeRegistered::dispatch($session->id, $member->id);

        return back()->with('success', 'Welcome! Your profile was created and you are checked in.');
    }

    private function openSession(string $token): DevotionSession
    {
        $session = DevotionSession::query()->where('qr_token', $token)->firstOrFail();
        abort_unless($session->status === 'open', 422, 'This check-in session is not open.');

        return $session;
    }

    private function record(DevotionSession $session, Member $member, string $attendeeType): bool
    {
        try {
            $record = AttendanceRecord::query()->firstOrCreate(
                [
                    'devotion_session_id' => $session->id,
                    'member_id' => $member->id,
                ],
                [
                    'attendance_date' => $session->session_date,
                    'event_type' => 'morning_devotion',
                    'status' => 'present',
                    'attendee_type' => $attendeeType,
                    'check_in_time' => now(),
                    'check_in_method' => 'qr_code',
                ],
            );

            return $record->wasRecentlyCreated;
        } catch (QueryException) {
            return false;
        }
    }

    private function maskEmail(?string $email): ?string
    {
        if (! $email || ! str_contains($email, '@')) {
            return null;
        }

        [$username, $domain] = explode('@', $email, 2);

        return substr($username, 0, 1).str_repeat('•', max(2, strlen($username) - 1)).'@'.$domain;
    }
}
