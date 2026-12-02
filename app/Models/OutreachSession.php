<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OutreachSession extends Model
{
    use Auditable, HasUuids;

    public const STATUSES = [
        'Draft',
        'Scheduled',
        'Active',
        'Completed',
        'Cancelled',
    ];

    protected $fillable = [
        'title',
        'description',
        'outreach_date',
        'start_time',
        'end_time',
        'location',
        'landmark',
        'contact_target',
        'volunteer_target',
        'status',
        'is_default_public',
        'created_by',
        'lead_user_id',
        'engagement_officer_id',
        'logging_officer_id',
        'assigned_officer_ids',
        'reminder_24h_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'outreach_date' => 'date',
            'contact_target' => 'integer',
            'volunteer_target' => 'integer',
            'is_default_public' => 'boolean',
            'assigned_officer_ids' => 'array',
            'reminder_24h_sent_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function leadUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lead_user_id');
    }

    public function engagementOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'engagement_officer_id');
    }

    public function loggingOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'logging_officer_id');
    }

    public function encounters(): HasMany
    {
        return $this->hasMany(OutreachEncounter::class, 'outreach_session_id');
    }

    public function assignedTeamCount(): int
    {
        $ids = is_array($this->assigned_officer_ids) ? $this->assigned_officer_ids : [];
        if ($this->lead_user_id) {
            $ids[] = $this->lead_user_id;
        }
        if ($this->engagement_officer_id) {
            $ids[] = $this->engagement_officer_id;
        }
        if ($this->logging_officer_id) {
            $ids[] = $this->logging_officer_id;
        }

        return count(array_unique(array_filter(array_map('intval', $ids))));
    }

    public function hasMinimumTwoPersonTeam(): bool
    {
        return $this->assignedTeamCount() >= 2;
    }
}
