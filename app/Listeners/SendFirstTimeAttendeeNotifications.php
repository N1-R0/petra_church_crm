<?php

namespace App\Listeners;

use App\Events\FirstTimeAttendeeRegistered;
use App\Models\DevotionSession;
use App\Models\Member;
use App\Notifications\NewAttendeeOperationsNotification;
use App\Notifications\WelcomeFirstTimeAttendeeNotification;
use App\Services\NotificationDeliveryService;
use App\Services\NotificationRecipientResolver;

class SendFirstTimeAttendeeNotifications
{
    public function __construct(
        private NotificationDeliveryService $deliveries,
        private NotificationRecipientResolver $recipients,
    ) {}

    public function handle(FirstTimeAttendeeRegistered $event): void
    {
        $session = DevotionSession::query()->find($event->sessionId);
        $member = Member::query()->find($event->memberId);

        if (! $session || ! $member || ! $member->email) {
            return;
        }

        $emailHash = hash('sha256', mb_strtolower(trim($member->email)));
        $welcomeKey = "attendance:first-time:{$member->id}:welcome:{$emailHash}";

        $this->deliveries->queueMail(
            eventKey: $welcomeKey,
            notificationType: WelcomeFirstTimeAttendeeNotification::class,
            recipient: $member->email,
            notification: new WelcomeFirstTimeAttendeeNotification($session, $member, $welcomeKey),
            metadata: ['session_id' => $session->id, 'member_id' => $member->id],
        );

        foreach ($this->recipients->newAttendeeOperations($session) as $recipient) {
            $eventKey = "attendance:first-time:{$member->id}:operations:user:{$recipient->id}";

            $this->deliveries->queueMail(
                eventKey: $eventKey,
                notificationType: NewAttendeeOperationsNotification::class,
                recipient: $recipient->email,
                notification: new NewAttendeeOperationsNotification($session, $member, $eventKey),
                notifiable: $recipient,
                metadata: ['session_id' => $session->id, 'member_id' => $member->id],
            );
        }
    }
}