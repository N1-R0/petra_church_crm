<?php

namespace App\Notifications;

use App\Models\DevotionSession;
use App\Models\Member;
use App\Notifications\Concerns\TracksNotificationDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelcomeFirstTimeAttendeeNotification extends Notification implements ShouldQueue
{
    use Queueable, TracksNotificationDelivery;

    public int $tries = 3;

    public function __construct(
        public DevotionSession $session,
        public Member $member,
        public string $deliveryEventKey,
    ) {
        $this->afterCommit();
        $this->onQueue('mail-essential');
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Welcome to Petra Church')
            ->markdown('emails.welcome-first-time-attendee', [
                'memberName' => $this->member->first_name,
                'sessionName' => $this->session->name,
                'sessionDate' => $this->session->session_date?->format('F j, Y'),
                'location' => $this->session->location,
                'privacyUrl' => route('privacy'),
                'supportEmail' => config('app.support_email'),
            ]);
    }
}