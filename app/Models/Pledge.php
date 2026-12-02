<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pledge extends Model
{
    use Auditable, HasUuids;

    public const STATUSES = [
        'Active',
        'Fulfilled',
        'Overdue',
        'Cancelled',
    ];

    protected $fillable = [
        'member_id',
        'title',
        'pledged_amount',
        'amount_paid',
        'currency',
        'start_date',
        'due_date',
        'status',
        'notes',
        'created_by',
    ];

    protected $appends = ['remaining_amount', 'progress_percentage'];

    protected function casts(): array
    {
        return [
            'pledged_amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'start_date' => 'date',
            'due_date' => 'date',
        ];
    }

    public function getRemainingAmountAttribute(): float
    {
        return max(0.0, round((float) $this->pledged_amount - (float) $this->amount_paid, 2));
    }

    public function getProgressPercentageAttribute(): float
    {
        $pledged = (float) $this->pledged_amount;
        if ($pledged <= 0) {
            return 0.0;
        }

        return min(100.0, round(((float) $this->amount_paid / $pledged) * 100, 1));
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(Donation::class, 'pledge_id');
    }

    public function recalculateFromVerifiedPayments(): void
    {
        $verifiedPaid = (float) $this->contributions()
            ->settled()
            ->sum('amount');

        $status = $this->status;
        if ($status !== 'Cancelled') {
            if ($verifiedPaid >= (float) $this->pledged_amount && (float) $this->pledged_amount > 0) {
                $status = 'Fulfilled';
            } elseif ($this->due_date && $this->due_date->isPast() && $verifiedPaid < (float) $this->pledged_amount) {
                $status = 'Overdue';
            } else {
                $status = 'Active';
            }
        }

        $this->update([
            'amount_paid' => round($verifiedPaid, 2),
            'status' => $status,
        ]);
    }
}
