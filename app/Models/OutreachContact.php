<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OutreachContact extends Model
{
    use Auditable, HasUuids;

    public const STATUSES = [
        'New',
        'Follow-up Required',
        'Contacted',
        'Awaiting Response',
        'Visited Petra',
        'Connected',
        'Converted to Member',
        'No Response',
        'Do Not Contact',
    ];

    protected $fillable = [
        'full_name',
        'phone',
        'normalized_phone',
        'email',
        'normalized_email',
        'area',
        'landmark',
        'preferred_contact_method',
        'support_needs',
        'follow_up_consent',
        'promotional_consent',
        'pastoral_contact_consent',
        'do_not_contact',
        'source',
        'status',
        'possible_match_flag',
        'possible_match_contact_id',
        'possible_match_member_id',
        'linked_member_id',
        'assigned_to',
        'next_follow_up_at',
        'last_contacted_at',
        'converted_at',
    ];

    protected function casts(): array
    {
        return [
            'follow_up_consent' => 'boolean',
            'promotional_consent' => 'boolean',
            'pastoral_contact_consent' => 'boolean',
            'do_not_contact' => 'boolean',
            'possible_match_flag' => 'boolean',
            'next_follow_up_at' => 'datetime',
            'last_contacted_at' => 'datetime',
            'converted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (OutreachContact $contact) {
            $contact->normalized_phone = self::normalizePhone($contact->phone);
            $contact->normalized_email = self::normalizeEmail($contact->email);
            if ($contact->status === 'Do Not Contact' || $contact->do_not_contact) {
                $contact->do_not_contact = true;
                $contact->promotional_consent = false;
                $contact->follow_up_consent = false;
            }
        });
    }

    public static function normalizePhone(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);
        if (! $digits) {
            return null;
        }

        // Normalize Nigerian 080/081/070/090/091 (11 digits starting with 0) to +234...
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            return '+234'.substr($digits, 1);
        }

        if (strlen($digits) === 13 && str_starts_with($digits, '234')) {
            return '+'.$digits;
        }

        return '+'.$digits;
    }

    public static function normalizeEmail(?string $email): ?string
    {
        if (! $email) {
            return null;
        }

        $trimmed = strtolower(trim($email));

        return $trimmed !== '' ? $trimmed : null;
    }

    public function encounters(): HasMany
    {
        return $this->hasMany(OutreachEncounter::class, 'outreach_contact_id');
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(OutreachFollowUp::class, 'outreach_contact_id');
    }

    public function consentRecords(): HasMany
    {
        return $this->hasMany(ConsentRecord::class, 'outreach_contact_id');
    }

    public function prayerRequests(): HasMany
    {
        return $this->hasMany(PrayerRequest::class, 'outreach_contact_id');
    }

    public function linkedMember(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'linked_member_id');
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function isEligibleForPromotionalBroadcast(): bool
    {
        if ($this->do_not_contact || $this->status === 'Do Not Contact' || ! $this->promotional_consent) {
            return false;
        }

        if (! $this->normalized_email || ! filter_var($this->normalized_email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $latestPromoConsent = $this->consentRecords()
            ->where('purpose', ConsentRecord::PURPOSE_PROMOTIONAL)
            ->latest('captured_at')
            ->first();

        if ($latestPromoConsent && (! $latestPromoConsent->granted || $latestPromoConsent->withdrawn_at !== null)) {
            return false;
        }

        return true;
    }
}
