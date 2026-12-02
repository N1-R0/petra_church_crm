<?php

namespace App\Services;

use App\Models\NotificationDelivery;
use Illuminate\Database\QueryException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notification as LaravelNotification;
use Illuminate\Support\Facades\Notification;
use Throwable;

class NotificationDeliveryService
{
    public function queueMail(
        string $eventKey,
        string $notificationType,
        string $recipient,
        LaravelNotification $notification,
        ?Model $notifiable = null,
        array $metadata = [],
    ): bool {
        try {
            $delivery = NotificationDelivery::query()->firstOrCreate(
                ['event_key' => $eventKey],
                [
                    'notification_type' => $notificationType,
                    'recipient' => mb_strtolower(trim($recipient)),
                    'channel' => 'mail',
                    'notifiable_type' => $notifiable ? $notifiable::class : null,
                    'notifiable_id' => $notifiable ? (string) $notifiable->getKey() : null,
                    'status' => 'queued',
                    'queued_at' => now(),
                    'metadata' => $metadata,
                ],
            );
        } catch (QueryException $exception) {
            // A concurrent request may win the unique event_key insert. Treat that
            // as an idempotent duplicate rather than surfacing an error to check-in.
            $sqlState = $exception->errorInfo[0] ?? null;
            if (! in_array($sqlState, ['23000', '23505'], true)) {
                report($exception);
            }

            return false;
        }

        if (! $delivery->wasRecentlyCreated) {
            return false;
        }

        try {
            if ($notifiable && method_exists($notifiable, 'notify')) {
                $notifiable->notify($notification);
            } else {
                Notification::route('mail', $recipient)->notify($notification);
            }

            return true;
        } catch (Throwable $exception) {
            $delivery->update([
                'status' => 'failed',
                'failed_at' => now(),
                'last_error' => mb_substr($exception->getMessage(), 0, 2000),
            ]);

            report($exception);

            return false;
        }
    }
}