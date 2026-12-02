<?php

namespace App\Notifications;

use App\Models\OutreachSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OutreachSessionScheduledNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public OutreachSession $session,
        public string $assignedRoleLabel = 'Outreach Officer',
        public bool $is24HourReminder = false,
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
        $prefix = $this->is24HourReminder ? '24-Hour Reminder: ' : 'Outreach Assignment: ';
        $sessionDate = $this->session->outreach_date?->format('F j, Y') ?? 'Upcoming';
        $timeRange = trim(($this->session->start_time ?? '').($this->session->end_time ? ' – '.$this->session->end_time : ''));

        return (new MailMessage)
            ->subject("{$prefix}{$this->session->title} · Petra Church CRM")
            ->markdown('emails.outreach-session-scheduled', [
                'sessionTitle' => $this->session->title,
                'sessionDate' => $sessionDate,
                'timeRange' => $timeRange ?: 'Scheduled time',
                'location' => $this->session->location,
                'assignedRole' => $this->assignedRoleLabel,
                'sessionUrl' => url('/outreach/sessions'),
                'isReminder' => $this->is24HourReminder,
            ]);
    }
}
