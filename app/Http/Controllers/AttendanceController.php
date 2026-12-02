<?php

namespace App\Http\Controllers;

use App\Events\AttendanceSessionClosed;
use App\Models\DevotionSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function index(): Response
    {
        $sessions = DevotionSession::query()
            ->withCount('attendanceRecords')
            ->orderByDesc('session_date')
            ->paginate(12);

        return Inertia::render('Attendance/Index', ['sessions' => $sessions]);
    }

    public function show(DevotionSession $session): Response
    {
        $session->load([
            'attendanceRecords' => fn ($query) => $query
                ->with('member:id,first_name,last_name,email')
                ->orderBy('check_in_time'),
        ]);

        return Inertia::render('Attendance/Show', [
            'session' => [
                ...$session->only('id', 'name', 'session_date', 'start_time', 'end_time', 'location', 'status', 'closed_at'),
                'records' => $session->attendanceRecords->map(fn ($record) => [
                    'id' => $record->id,
                    'name' => $record->member?->full_name ?? $record->guest_name ?? 'Guest',
                    'email' => $record->member?->email ?? $record->guest_email,
                    'attendee_type' => $record->attendee_type,
                    'status' => $record->status,
                    'check_in_time' => $record->check_in_time,
                    'check_in_method' => $record->check_in_method,
                ])->values(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'session_date' => 'required|date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'location' => 'required|string|max:150',
        ]);

        DevotionSession::query()->create([
            ...$data,
            'qr_token' => Str::random(40),
            'status' => 'scheduled',
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Devotion session created.');
    }

    public function status(Request $request, DevotionSession $session): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['scheduled', 'open', 'closed', 'cancelled'])],
        ]);

        $closureSequence = DB::transaction(function () use ($session, $data): ?int {
            $locked = DevotionSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();
            $nextStatus = $data['status'];

            if ($locked->status === $nextStatus) {
                return null;
            }

            $updates = ['status' => $nextStatus];

            if ($nextStatus === 'closed') {
                $updates['closed_at'] = now();
                $updates['closure_sequence'] = $locked->closure_sequence + 1;
            } elseif ($locked->status === 'closed') {
                $updates['closed_at'] = null;
            }

            $locked->update($updates);

            return $nextStatus === 'closed' ? (int) $locked->closure_sequence : null;
        });

        if ($closureSequence !== null) {
            AttendanceSessionClosed::dispatch($session->id, $closureSequence);
        }

        return back()->with('success', 'Session status updated.');
    }
}
