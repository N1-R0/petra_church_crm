<?php

namespace App\Listeners;

use App\Events\AttendanceSessionClosed;
use App\Models\AttendanceRecord;
use App\Models\DevotionSession;
use App\Notifications\AttendanceSessionClosedNotification;
use App\Services\NotificationDeliveryService;
use App\Services\NotificationRecipientResolver;

class SendAttendanceSessionClosedNotifications
{
    public function __construct(
        private NotificationDeliveryService $deliveries,
        private NotificationRecipientResolver $recipients,
    ) {}

    public function handle(AttendanceSessionClosed $event): void
    {
        $session = DevotionSession::query()->find($event->sessionId);

        if (! $session) {
            return;
        }

        $records = AttendanceRecord::query()
            ->where('devotion_session_id', $session->id)
            ->where('status', 'present');

        $total = (clone $records)->count();
        $existingMembers = (clone $records)->where('attendee_type', 'member')->count();
        $firstTime = (clone $records)->where('attendee_type', 'first_time')->count();
        $methodBreakdown = (clone $records)
            ->selectRaw('check_in_method, COUNT(*) as total')
            ->groupBy('check_in_method')
            ->pluck('total', 'check_in_method')
            ->map(fn ($count) => (int) $count)
            ->all();
        ksort($methodBreakdown);

        $summary = [
            'total' => $total,
            'existing_members' => $existingMembers,
            'first_time_attendees' => $firstTime,
            'check_in_methods' => $methodBreakdown,
        ];

        foreach ($this->recipients->attendanceSessionReport($session) as $recipient) {
            $eventKey = "attendance:session:{$session->id}:closed:{$event->closureSequence}:user:{$recipient->id}";

            $this->deliveries->queueMail(
                eventKey: $eventKey,
                notificationType: AttendanceSessionClosedNotification::class,
                recipient: $recipient->email,
                notification: new AttendanceSessionClosedNotification($session, $summary, $eventKey),
                notifiable: $recipient,
                metadata: [
                    'session_id' => $session->id,
                    'closure_sequence' => $event->closureSequence,
                ],
            );
        }
    }
}