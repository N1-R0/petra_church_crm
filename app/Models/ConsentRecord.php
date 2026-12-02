<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsentRecord extends Model
{
    use Auditable, HasUuids;

    public const PURPOSE_FOLLOW_UP = 'follow_up_contact';

    public const PURPOSE_PROMOTIONAL = 'promotional_messages';

    public const PURPOSE_PASTORAL = 'pastoral_contact';

    public const PURPOSES = [
        self::PURPOSE_FOLLOW_UP,
        self::PURPOSE_PROMOTIONAL,
        self::PURPOSE_PASTORAL,
    ];

    protected $fillable = [
        'outreach_contact_id',
        'member_id',
        'purpose',
        'granted',
        'notice_version',
        'source',
        'captured_at',
        'withdrawn_at',
    ];

    protected function casts(): array
    {
        return [
            'granted' => 'boolean',
            'captured_at' => 'datetime',
            'withdrawn_at' => 'datetime',
        ];
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(OutreachContact::class, 'outreach_contact_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}
