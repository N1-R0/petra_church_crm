<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GivingActivityNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $eventTitle,
        public string $safeSummary = 'A contribution has been recorded in your Petra account. Sign in securely to review the details.',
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
            ->subject('Petra Church CRM: '.$this->eventTitle)
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->safeSummary)
            ->action('Sign in to Petra Church CRM', route('my-giving.index'))
            ->line('For your privacy and security, financial amounts and contribution details are never included in email notifications.')
            ->line('If you did not expect this update, please contact '.config('app.support_email', 'finance@petrachurch.org').'.');
    }
}
