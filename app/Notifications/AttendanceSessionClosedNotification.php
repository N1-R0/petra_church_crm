<?php

namespace App\Notifications;

use App\Models\DevotionSession;
use App\Notifications\Concerns\TracksNotificationDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AttendanceSessionClosedNotification extends Notification implements ShouldQueue
{
    use Queueable, TracksNotificationDelivery;

    public int $tries = 3;

    public function __construct(
        public DevotionSession $session,
        public array $summary,
        public string $deliveryEventKey,
    ) {
        $this->afterCommit();
        $this->onQueue('mail-operational');
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Attendance closed · '.$this->session->name.' · '.$this->session->session_date?->format('M j, Y'))
            ->markdown('emails.attendance-session-closed', [
                'sessionName' => $this->session->name,
                'sessionDate' => $this->session->session_date?->format('F j, Y'),
                'timeRange' => substr((string) $this->session->start_time, 0, 5).' – '.substr((string) $this->session->end_time, 0, 5),
                'location' => $this->session->location,
                'summary' => $this->summary,
                'registerUrl' => route('attendance.show', $this->session),
            ]);
    }
}