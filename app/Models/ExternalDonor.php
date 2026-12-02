<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExternalDonor extends Model
{
    use Auditable, HasUuids;

    protected $fillable = [
        'full_name',
        'email',
        'phone',
        'consent_granted',
        'linked_member_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'consent_granted' => 'boolean',
        ];
    }

    public function linkedMember(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'linked_member_id');
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(Donation::class, 'external_donor_id');
    }

    public function getDonorAliasAttribute(): string
    {
        return 'EXT-'.strtoupper(substr(md5((string) $this->id), 0, 6));
    }

    public function maskedName(): string
    {
        $parts = preg_split('/\s+/', trim($this->full_name)) ?: [];
        $first = $parts[0] ?? 'External';
        $last = $parts[1] ?? 'Donor';

        return substr($first, 0, 1).'*** '.substr($last, 0, 1).'*** ('.$this->donor_alias.')';
    }
}
