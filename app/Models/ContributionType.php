<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContributionType extends Model
{
    use Auditable, HasUuids;

    public const DEFAULT_TYPES = [
        'Tithe',
        'Offering',
        'Special Offering',
        'Building Fund',
        'Welfare',
        'Missions',
        'Thanksgiving',
        'Pledge Payment',
        'Other',
    ];

    protected $fillable = [
        'name',
        'slug',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(Donation::class, 'contribution_type_id');
    }
}
