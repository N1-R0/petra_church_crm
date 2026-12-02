<?php

namespace App\Notifications;

use App\Models\PrayerRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewPrayerRequestNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public PrayerRequest $prayerRequest,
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
        $reviewUrl = url('/pastoral/prayers');
        $reference = $this->prayerRequest->referenceCode();
        $submittedDate = ($this->prayerRequest->submitted_at ?? $this->prayerRequest->created_at ?? now())->format('F j, Y');
        $confidentiality = $this->prayerRequest->confidentiality_level ?? 'Pastoral Restricted';

        return (new MailMessage)
            ->subject("New Prayer Request Submitted ({$reference}) · Petra Church CRM")
            ->markdown('emails.new-prayer-request', [
                'reference' => $reference,
                'submittedDate' => $submittedDate,
                'confidentiality' => $confidentiality,
                'category' => $this->prayerRequest->category ?: 'General',
                'reviewUrl' => $reviewUrl,
            ]);
    }
}
