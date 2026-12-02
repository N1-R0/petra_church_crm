<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrayerRequest extends Model
{
    use Auditable, HasUuids;

    public const STATUSES = [
        'New',
        'Acknowledged',
        'Assigned',
        'In Prayer',
        'Follow-Up Required',
        'Followed Up',
        'Resolved',
        'Closed',
        // Legacy aliases kept for compatibility
        'Open',
        'Contacted',
        'Archived',
    ];

    public const ACTIVE_STATUSES = [
        'New',
        'Acknowledged',
        'Assigned',
        'In Prayer',
        'Follow-Up Required',
        'Followed Up',
        'Resolved',
        'Closed',
    ];

    public const CONFIDENTIALITY_LEVELS = [
        'Pastoral Restricted',
        'Prayer Team Restricted',
        'Secretariat Operational',
        'Anonymous for Prayer Session',
    ];

    public const CATEGORIES = [
        'Healing & Health',
        'Family & Marriage',
        'Career & Finance',
        'Spiritual Growth',
        'Guidance & Direction',
        'Thanksgiving',
        'Deliverance & Protection',
        'Other',
    ];

    protected $fillable = [
        'outreach_contact_id',
        'member_id',
        'guest_name',
        'guest_phone',
        'guest_email',
        'area',
        'request_text',
        'category',
        'confidentiality_level',
        'contact_requested',
        'preferred_contact_method',
        'status',
        'submitted_source',
        'assigned_to',
        'restricted',
        'pastoral_notes',
        'follow_up_due_at',
        'follow_up_method',
        'follow_up_outcome',
        'submitted_at',
        'acknowledged_at',
        'followed_up_at',
        'resolved_at',
    ];

    protected $hidden = [
        'request_text',
        'pastoral_notes',
    ];

    protected function casts(): array
    {
        return [
            'restricted' => 'boolean',
            'contact_requested' => 'boolean',
            'follow_up_due_at' => 'datetime',
            'submitted_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'followed_up_at' => 'datetime',
            'resolved_at' => 'datetime',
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

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function referenceCode(): string
    {
        return 'PR-'.strtoupper(substr(str_replace('-', '', (string) $this->id), 0, 8));
    }

    public function requesterDisplayName(): string
    {
        if ($this->member) {
            return $this->member->full_name;
        }
        if ($this->guest_name) {
            return $this->guest_name;
        }
        if ($this->contact && $this->contact->full_name) {
            return $this->contact->full_name;
        }

        return 'Anonymous Guest';
    }
}
