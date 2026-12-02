<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Testimony extends Model
{
    use Auditable, HasUuids;

    public const STATUSES = [
        'Submitted',
        'Under Review',
        'Approved',
        'Declined',
        'Published',
        'Archived',
    ];

    public const CATEGORIES = [
        'Healing',
        'Provision & Breakthrough',
        'Family Restoration',
        'Salvation & Growth',
        'Protection',
        'Academic & Career',
        'Other',
    ];

    protected $fillable = [
        'member_id',
        'guest_name',
        'guest_phone',
        'guest_email',
        'testimony_text',
        'redacted_text',
        'category',
        'occurred_at',
        'submitted_source',
        'publication_consent',
        'contact_consent',
        'status',
        'review_notes',
        'reviewed_by',
        'reviewed_at',
        'published_at',
    ];

    protected $hidden = [
        'testimony_text',
        'review_notes',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'date',
            'publication_consent' => 'boolean',
            'contact_consent' => 'boolean',
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function referenceCode(): string
    {
        return 'TM-'.strtoupper(substr(str_replace('-', '', (string) $this->id), 0, 8));
    }

    public function requesterDisplayName(): string
    {
        if ($this->member) {
            return $this->member->full_name;
        }

        return $this->guest_name ?: 'Anonymous Guest';
    }
}
