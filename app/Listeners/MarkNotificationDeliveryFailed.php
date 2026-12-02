<?php

namespace App\Listeners;

use App\Models\NotificationDelivery;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Support\Facades\DB;
use Throwable;

class MarkNotificationDeliveryFailed
{
    public function handle(NotificationFailed $event): void
    {
        if ($event->channel !== 'mail' || ! method_exists($event->notification, 'deliveryEventKey')) {
            return;
        }

        $exception = $event->data['exception'] ?? null;
        $message = $exception instanceof Throwable ? $exception->getMessage() : 'Notification delivery failed.';

        NotificationDelivery::query()
            ->where('event_key', $event->notification->deliveryEventKey())
            ->update([
                'status' => 'failed',
                'attempt_count' => DB::raw('attempt_count + 1'),
                'failed_at' => now(),
                'last_error' => mb_substr($message, 0, 2000),
            ]);
    }
}