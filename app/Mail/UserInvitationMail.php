<?php

namespace App\Mail;

use App\Models\UserInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class UserInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public UserInvitation $invitation,
        public string $token,
    ) {}

    public function build(): self
    {
        $acceptUrl = route('invitation.accept', ['token' => $this->token]);

        return $this->subject('Your Petra Church CRM invitation')
            ->markdown('emails.user-invitation', [
                'acceptUrl' => $acceptUrl,
                'role' => $this->invitation->role,
                'expiresAt' => $this->invitation->expires_at?->format('F j, Y \a\t g:i A') ?? '48 hours',
                'supportEmail' => config('app.support_email', 'finance@petrachurch.org'),
            ]);
    }
}
