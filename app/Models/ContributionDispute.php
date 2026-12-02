<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContributionDispute extends Model
{
    use Auditable, HasUuids;

    public const REQUEST_TYPES = [
        'Missing Contribution',
        'Wrong Amount',
        'Wrong Date',
        'Wrong Contribution Type',
        'Duplicate Contribution',
        'Receipt Request',
        'Other',
        // Legacy case compatibility
        'Missing contribution',
        'Incorrect amount',
        'Incorrect contribution type',
        'Incorrect date',
        'Duplicate contribution',
        'Receipt request',
    ];

    public const DISPLAY_REQUEST_TYPES = [
        'Missing Contribution',
        'Wrong Amount',
        'Wrong Date',
        'Wrong Contribution Type',
        'Duplicate Contribution',
        'Receipt Request',
        'Other',
    ];

    public const STATUSES = [
        'Submitted',
        'Under Review',
        'Resolved',
        'Rejected',
        'Closed',
    ];

    protected $fillable = [
        'member_id',
        'contribution_id',
        'request_type',
        'description',
        'supporting_reference',
        'status',
        'assigned_to',
        'resolution_summary',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function contribution(): BelongsTo
    {
        return $this->belongsTo(Donation::class, 'contribution_id');
    }

    public function assignedToUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
