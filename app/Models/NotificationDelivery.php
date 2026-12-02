<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class NotificationDelivery extends Model
{
    use HasUuids;

    protected $fillable = [
        'event_key',
        'notification_type',
        'recipient',
        'channel',
        'notifiable_type',
        'notifiable_id',
        'status',
        'attempt_count',
        'queued_at',
        'sent_at',
        'failed_at',
        'last_error',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'attempt_count' => 'integer',
            'queued_at' => 'datetime',
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }
}