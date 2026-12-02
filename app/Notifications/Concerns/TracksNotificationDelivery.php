<?php

namespace App\Notifications\Concerns;

use App\Models\NotificationDelivery;
use Throwable;

trait TracksNotificationDelivery
{
    public function deliveryEventKey(): string
    {
        return $this->deliveryEventKey;
    }

    public function failed(Throwable $exception): void
    {
        NotificationDelivery::query()
            ->where('event_key', $this->deliveryEventKey())
            ->update([
                'status' => 'failed',
                'failed_at' => now(),
                'last_error' => mb_substr($exception->getMessage(), 0, 2000),
            ]);
    }
}