<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

trait Auditable
{
    private const REDACTED_KEYS = [
        'password',
        'remember_token',
        'token',
        'token_hash',
        'reset_token',
        'otp',
        'otp_hash',
        'request_text',
        'prayer_request_details',
        'testimony_text',
        'redacted_text',
        'pastoral_notes',
        'bank_account',
        'account_number',
        'app_key',
        'smtp_password',
        'db_password',
    ];

    protected static function bootAuditable(): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            static::$event(function (Model $model) use ($event) {
                if (! Schema::hasTable('audit_logs')) {
                    return;
                }

                AuditLog::create([
                    'user_id' => Auth::id(),
                    'event' => $event,
                    'auditable_type' => $model::class,
                    'auditable_id' => (string) $model->getKey(),
                    'old_values' => $event === 'updated' ? static::sanitizeAuditPayload($model->getOriginal()) : null,
                    'new_values' => $event === 'deleted' ? null : static::sanitizeAuditPayload($model->getAttributes()),
                    'ip_address' => request()?->ip(),
                    'user_agent' => request()?->userAgent(),
                ]);
            });
        }
    }

    protected static function sanitizeAuditPayload(?array $payload): ?array
    {
        if (! is_array($payload)) {
            return null;
        }

        foreach (self::REDACTED_KEYS as $key) {
            unset($payload[$key]);
        }

        return $payload;
    }
}
