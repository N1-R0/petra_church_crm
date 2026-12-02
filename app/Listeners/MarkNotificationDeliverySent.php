<?php

namespace App\Listeners;

use App\Models\NotificationDelivery;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\DB;

class MarkNotificationDeliverySent
{
    public function handle(NotificationSent $event): void
    {
        if ($event->channel !== 'mail' || ! method_exists($event->notification, 'deliveryEventKey')) {
            return;
        }

        NotificationDelivery::query()
            ->where('event_key', $event->notification->deliveryEventKey())
            ->update([
                'status' => 'sent',
                'attempt_count' => DB::raw('attempt_count + 1'),
                'sent_at' => now(),
                'failed_at' => null,
                'last_error' => null,
            ]);
    }
}