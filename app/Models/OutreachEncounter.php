<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutreachEncounter extends Model
{
    use Auditable, HasUuids;

    protected $fillable = [
        'outreach_contact_id',
        'outreach_session_id',
        'location',
        'landmark',
        'captured_by',
        'notes',
        'follow_up_required',
        'prayer_requested',
        'encountered_at',
    ];

    protected function casts(): array
    {
        return [
            'follow_up_required' => 'boolean',
            'prayer_requested' => 'boolean',
            'encountered_at' => 'datetime',
        ];
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(OutreachContact::class, 'outreach_contact_id');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(OutreachSession::class, 'outreach_session_id');
    }

    public function capturedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'captured_by');
    }
}
