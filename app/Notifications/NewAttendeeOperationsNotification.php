<?php

namespace App\Notifications;

use App\Models\DevotionSession;
use App\Models\Member;
use App\Notifications\Concerns\TracksNotificationDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewAttendeeOperationsNotification extends Notification implements ShouldQueue
{
    use Queueable, TracksNotificationDelivery;

    public int $tries = 3;

    public function __construct(
        public DevotionSession $session,
        public Member $member,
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
            ->subject('First-time attendee checked in · '.$this->session->name)
            ->markdown('emails.new-attendee-operations', [
                'attendeeName' => $this->member->full_name,
                'sessionName' => $this->session->name,
                'sessionDate' => $this->session->session_date?->format('F j, Y'),
                'location' => $this->session->location,
                'memberUrl' => route('members.show', $this->member),
            ]);
    }
}