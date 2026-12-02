<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class Donation extends Model
{
    use Auditable, HasUuids;

    public const STATUS_SELF_REPORTED = 'Self Reported';

    public const STATUS_PENDING_VERIFICATION = 'Pending Verification';

    public const STATUS_VERIFIED = 'Verified';

    public const TYPES = [
        'Tithe',
        'Offering',
        'Sunday Offering',
        'Special Offering',
        'Building Fund',
        'Welfare',
        'Welfare / Benevolence',
        'Missions',
        'Missions / Outreach',
        'Thanksgiving',
        'Pledge Payment',
        'Youth / Ministry Support',
        'Other',
    ];

    public const PAYMENT_METHODS = [
        'Cash',
        'Bank Transfer',
        'Card',
        'POS',
        'Online Payment',
        'Other',
    ];

    public const STATUSES = [
        'Self Reported',
        'Pending Verification',
        'Pending',
        'Verified',
        'Disputed',
        'Reversed',
        'Cancelled',
    ];

    public const DONOR_TYPES = [
        'member',
        'external',
        'anonymous',
    ];

    protected $fillable = [
        'member_id',
        'donor_type',
        'external_donor_id',
        'is_anonymous',
        'contribution_type_id',
        'contribution_type',
        'fund',
        'amount',
        'currency',
        'donation_date',
        'service_id',
        'pledge_id',
        'payment_method',
        'external_reference',
        'bank_match_reference',
        'receipt_number',
        'verification_code',
        'status',
        'entry_source',
        'self_reported_at',
        'processed_at',
        'notes',
        'reconciliation_notes',
        'recorded_by',
        'verified_by',
        'verified_at',
        'reversed_by',
        'reversed_at',
        'reversal_reason',
        'correction_history',
    ];

    protected function casts(): array
    {
        return [
            'is_anonymous' => 'boolean',
            'donation_date' => 'date',
            'amount' => 'decimal:2',
            'self_reported_at' => 'datetime',
            'processed_at' => 'datetime',
            'verified_at' => 'datetime',
            'reversed_at' => 'datetime',
            'correction_history' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (Donation $donation) {
            if ($donation->isVerified()) {
                throw new LogicException('Verified financial contributions cannot be deleted. Use the reversal workflow.');
            }
        });
    }

    public function isVerified(): bool
    {
        return in_array(strtolower((string) $this->status), ['verified', 'completed'], true);
    }

    public function isSelfReported(): bool
    {
        return strtolower((string) $this->status) === 'self reported'
            || ($this->entry_source === 'self_reported' && $this->isPending());
    }

    public function isPending(): bool
    {
        return in_array(strtolower((string) $this->status), ['pending', 'pending verification', 'self reported'], true);
    }

    public function isDisputed(): bool
    {
        return strtolower((string) $this->status) === 'disputed';
    }

    public function isReversed(): bool
    {
        return in_array(strtolower((string) $this->status), ['reversed', 'refunded'], true);
    }

    public function isCancelled(): bool
    {
        return in_array(strtolower((string) $this->status), ['cancelled', 'failed'], true);
    }

    public function canBeModifiedByMember(): bool
    {
        return ! $this->isVerified()
            && ! $this->isReversed()
            && ! $this->isCancelled()
            && $this->isPending();
    }

    public function normalizedStatus(): string
    {
        return match (strtolower((string) $this->status)) {
            'verified', 'completed' => 'Verified',
            'self reported' => 'Self Reported',
            'pending verification' => 'Pending Verification',
            'pending' => 'Pending',
            'disputed' => 'Disputed',
            'reversed', 'refunded' => 'Reversed',
            'cancelled', 'failed' => 'Cancelled',
            default => ucfirst((string) $this->status),
        };
    }

    public function resolvedType(): string
    {
        return $this->contribution_type ?: ($this->fund ?: 'Offering');
    }

    public function resolvedDonorType(): string
    {
        if ($this->is_anonymous || $this->donor_type === 'anonymous') {
            return 'anonymous';
        }
        if ($this->external_donor_id || $this->donor_type === 'external') {
            return 'external';
        }

        return 'member';
    }

    public function scopeSettled(Builder $query): Builder
    {
        return $query->whereIn('status', ['Verified', 'verified', 'completed']);
    }

    public function scopePendingVerification(Builder $query): Builder
    {
        return $query->whereIn('status', [
            'Pending',
            'pending',
            'Pending Verification',
            'pending verification',
            'Self Reported',
            'self reported',
        ]);
    }

    public function scopeReversedOrCancelled(Builder $query): Builder
    {
        return $query->whereIn('status', ['Reversed', 'reversed', 'refunded', 'Cancelled', 'cancelled', 'failed']);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function externalDonor(): BelongsTo
    {
        return $this->belongsTo(ExternalDonor::class, 'external_donor_id');
    }

    public function typeRecord(): BelongsTo
    {
        return $this->belongsTo(ContributionType::class, 'contribution_type_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(DevotionSession::class, 'service_id');
    }

    public function pledge(): BelongsTo
    {
        return $this->belongsTo(Pledge::class, 'pledge_id');
    }

    public function recordedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function verifiedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function reversedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reversed_by');
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(ContributionDispute::class, 'contribution_id');
    }
}
