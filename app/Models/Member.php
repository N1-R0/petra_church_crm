<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends Model
{
    use Auditable, HasUuids, SoftDeletes;

    protected $fillable = [
        'household_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'status',
        'gender',
        'date_of_birth',
        'join_date',
        'address',
        'city',
        'state',
        'postal_code',
        'role',
        'youth_church',
        'photo_url',
        'passport_photo',
        'emergency_contact_name',
        'emergency_contact_phone',
        'notes',
    ];

    protected $appends = ['full_name', 'age', 'initials', 'donor_alias'];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'join_date' => 'date',
        ];
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function getAgeAttribute(): ?int
    {
        return $this->date_of_birth?->age;
    }

    public function getInitialsAttribute(): string
    {
        return strtoupper(substr((string) $this->first_name, 0, 1).substr((string) $this->last_name, 0, 1));
    }

    public function getDonorAliasAttribute(): string
    {
        return 'DNR-'.strtoupper(substr(str_replace('-', '', (string) $this->id), 0, 6));
    }

    public function maskedName(): string
    {
        $first = $this->first_name ? substr($this->first_name, 0, 1).str_repeat('•', max(2, strlen($this->first_name) - 1)) : 'M••';
        $last = $this->last_name ? substr($this->last_name, 0, 1).str_repeat('•', max(2, strlen($this->last_name) - 1)) : 'B••';

        return "{$first} {$last} ({$this->donor_alias})";
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'member_id');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(UserInvitation::class, 'member_id');
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function ministryGroups(): BelongsToMany
    {
        return $this->belongsToMany(MinistryGroup::class)->withPivot(['joined_at', 'role'])->withTimestamps();
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    public function pledges(): HasMany
    {
        return $this->hasMany(Pledge::class);
    }

    public function contributionDisputes(): HasMany
    {
        return $this->hasMany(ContributionDispute::class);
    }

    public function communications(): HasMany
    {
        return $this->hasMany(Communication::class);
    }

    public function pastoralNotes(): HasMany
    {
        return $this->hasMany(PastoralNote::class);
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        if (! $term) {
            return $q;
        }

        return $q->where(fn (Builder $b) => $b
            ->whereRaw('LOWER(first_name) LIKE ?', ['%'.strtolower($term).'%'])
            ->orWhereRaw('LOWER(last_name) LIKE ?', ['%'.strtolower($term).'%'])
            ->orWhereRaw('LOWER(email) LIKE ?', ['%'.strtolower($term).'%'])
            ->orWhere('phone', 'like', "%$term%"));
    }
}
