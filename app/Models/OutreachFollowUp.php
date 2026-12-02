<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutreachFollowUp extends Model
{
    use Auditable, HasUuids;

    public const METHODS = [
        'Call',
        'WhatsApp',
        'Email',
        'In Person',
        'Other',
    ];

    public const STATUSES = [
        'Pending',
        'In Progress',
        'Completed',
        'Cancelled',
    ];

    protected $fillable = [
        'outreach_contact_id',
        'assigned_by',
        'assigned_to',
        'assigned_at',
        'due_at',
        'next_follow_up_at',
        'last_contacted_at',
        'follow_up_method',
        'outcome',
        'status',
        'notes',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'due_at' => 'datetime',
            'next_follow_up_at' => 'datetime',
            'last_contacted_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(OutreachContact::class, 'outreach_contact_id');
    }

    public function assignedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function assignedToUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function isOverdue(): bool
    {
        return $this->status !== 'Completed'
            && $this->status !== 'Cancelled'
            && $this->due_at !== null
            && $this->due_at->isPast()
            && ! $this->due_at->isToday();
    }
}
