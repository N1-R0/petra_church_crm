<?php

namespace App\Notifications;

use App\Models\UserInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MemberAccountReadyNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public string $rawToken;

    public function __construct(
        public UserInvitation $invitation,
        public string $token,
        public string $memberName,
    ) {
        $this->rawToken = $this->token;
        $this->afterCommit();
        $this->onQueue('mail-essential');
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $acceptUrl = route('invitation.accept', ['token' => $this->token]);
        $expiresAt = $this->invitation->expires_at?->format('F j, Y \a\t g:i A') ?? 'in 48 hours';
        $supportEmail = config('app.support_email', 'finance@petrachurch.org');

        return (new MailMessage)
            ->subject('Your Petra Church CRM account is ready')
            ->markdown('emails.member-account-ready', [
                'memberName' => $this->memberName,
                'acceptUrl' => $acceptUrl,
                'expiresAt' => $expiresAt,
                'supportEmail' => $supportEmail,
            ]);
    }
}
