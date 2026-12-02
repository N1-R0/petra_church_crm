<?php

namespace App\Models;

use App\Services\PermissionRegistry;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLES = [
        'general_admin',
        'finance_admin',
        'accounts_officer',
        'lead_pastor',
        'pastor',
        'secretariat',
        'outreach_officer',
        'staff',
        'member',
        // Legacy aliases accepted for backward compatibility
        'admin',
        'finance',
    ];

    public const ADMIN_ASSIGNABLE_ROLES = [
        'general_admin',
        'finance_admin',
        'accounts_officer',
        'lead_pastor',
        'pastor',
        'secretariat',
        'outreach_officer',
        'staff',
        'member',
    ];

    public const STATUSES = ['invited', 'active', 'suspended'];

    public const GIVING_PERMISSIONS = [
        'view_own_giving',
        'submit_own_contribution',
        'view_finance_dashboard',
        'view_named_contributions',
        'view_aggregate_giving',
        'record_contribution',
        'verify_contribution',
        'dispute_contribution',
        'correct_contribution',
        'reverse_contribution',
        'manage_pledges',
        'export_finance_reports',
        'export_aggregate_report',
        'access_named_donor_reconciliation',
        'generate_statement',
        'manage_finance_configuration',
        'manage_giving_configuration',
        'access_prayer_requests',
        'view_restricted_prayer_details',
        'view_prayer_requests',
        'view_testimonies',
        'review_testimonies',
        'export_prayer_requests',
        'export_testimonies',
        'view_outreach_dashboard',
        'capture_outreach_contacts',
        'view_outreach_contacts',
        'manage_outreach_sessions',
        'assign_outreach_followups',
        'complete_outreach_followups',
        'convert_outreach_contact',
        'send_outreach_broadcasts',
    ];

    protected $fillable = [
        'member_id',
        'name',
        'email',
        'password',
        'role',
        'giving_permissions',
        'permissions',
        'communication_preferences',
        'status',
        'photo_url',
        'youth_church',
        'last_login_at',
        'privacy_notice_version',
        'privacy_acknowledged_at',
        'terms_version',
        'terms_accepted_at',
        'email_verified_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'privacy_acknowledged_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'password' => 'hashed',
            'giving_permissions' => 'array',
            'permissions' => 'array',
            'communication_preferences' => 'array',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function inAppNotifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'recipient_user_id');
    }

    public function canonicalRole(): string
    {
        return PermissionRegistry::canonicalRole($this->role);
    }

    public function hasRole(string ...$roles): bool
    {
        $canonicalUserRole = $this->canonicalRole();
        foreach ($roles as $role) {
            if ($this->role === $role || $canonicalUserRole === PermissionRegistry::canonicalRole($role)) {
                return true;
            }
        }

        return false;
    }

    public function isAdmin(): bool
    {
        return $this->canonicalRole() === 'general_admin';
    }

    public function isMemberRole(): bool
    {
        return $this->canonicalRole() === 'member';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function explicitGivingPermissions(): array
    {
        $legacy = is_array($this->giving_permissions) ? $this->giving_permissions : [];
        $modern = is_array($this->permissions) ? $this->permissions : [];

        return array_values(array_unique(array_merge($legacy, $modern)));
    }

    public function hasExplicitGivingPermission(string $permission): bool
    {
        return in_array($permission, $this->explicitGivingPermissions(), true);
    }

    public function hasPermission(string $permission): bool
    {
        if (! $this->isActive()) {
            return false;
        }

        if ($this->hasExplicitGivingPermission($permission)) {
            return true;
        }

        // Legacy permission compatibility mapping
        $aliases = [
            'access_named_donor_reconciliation' => 'view_named_contributions',
            'view_aggregate_giving' => 'view_finance_dashboard',
            'export_aggregate_report' => 'export_finance_reports',
            'manage_giving_configuration' => 'manage_finance_configuration',
            'access_prayer_requests' => 'view_restricted_prayer_details',
        ];
        if (isset($aliases[$permission]) && $this->hasExplicitGivingPermission($aliases[$permission])) {
            return true;
        }
        $reverseAlias = array_search($permission, $aliases, true);
        if ($reverseAlias !== false && $this->hasExplicitGivingPermission($reverseAlias)) {
            return true;
        }

        $roleDefaults = PermissionRegistry::defaultPermissionsForRole($this->canonicalRole());

        if (in_array($permission, $roleDefaults, true)) {
            return true;
        }

        // Member-linked accounts always get own-giving & statement permissions
        if (in_array($permission, ['view_own_giving', 'submit_own_contribution', 'generate_statement'], true)
            && ($this->member_id !== null || $this->canonicalRole() === 'member')) {
            return true;
        }

        // Optional policy flag for Pastor aggregate giving
        if ($permission === 'view_aggregate_giving'
            && in_array($this->canonicalRole(), ['lead_pastor', 'pastor'], true)
            && (bool) config('features.pastor_aggregate_giving_access', false)) {
            return true;
        }

        return false;
    }

    public function effectivePermissions(): array
    {
        $all = array_unique(array_merge(PermissionRegistry::allPermissions(), self::GIVING_PERMISSIONS));

        return array_values(array_filter(
            $all,
            fn (string $perm) => $this->hasPermission($perm)
        ));
    }

    public function canManageUsers(): bool
    {
        return $this->hasPermission('manage_users');
    }

    public function canAccessOutreach(): bool
    {
        if (! config('features.outreach', true)) {
            return false;
        }

        return $this->hasPermission('view_outreach_dashboard')
            || $this->hasPermission('view_outreach_contacts')
            || $this->hasPermission('capture_outreach_contacts');
    }

    public function canManageOutreach(): bool
    {
        if (! config('features.outreach', true)) {
            return false;
        }

        return $this->hasPermission('manage_outreach_sessions')
            || $this->hasPermission('assign_outreach_followups')
            || $this->hasPermission('complete_outreach_followups')
            || $this->hasPermission('convert_outreach_contact')
            || $this->hasPermission('capture_outreach_contacts');
    }

    public function canAccessPrayerRequests(): bool
    {
        if (! config('features.prayer', true)) {
            return false;
        }

        return $this->hasPermission('view_restricted_prayer_details');
    }

    public function canAccessPrayerInbox(): bool
    {
        if (! config('features.prayer', true)) {
            return false;
        }

        return $this->hasPermission('view_prayer_requests') || $this->hasPermission('view_restricted_prayer_details');
    }

    public function canAccessTestimonies(): bool
    {
        if (! config('features.testimonies', true)) {
            return false;
        }

        return $this->hasPermission('view_testimonies') || $this->hasPermission('review_testimonies');
    }

    public function hasGivingPermission(string $permission): bool
    {
        if (! $this->isActive() || ! config('features.giving')) {
            return false;
        }

        return match ($permission) {
            'view_own_giving', 'generate_statement' => $this->hasPermission('view_own_giving'),
            'view_aggregate_giving' => $this->hasPermission('view_finance_dashboard') || $this->hasPermission('view_aggregate_giving'),
            'export_aggregate_report' => $this->hasPermission('export_finance_reports') || $this->hasPermission('export_aggregate_report'),
            'manage_giving_configuration' => $this->hasPermission('manage_finance_configuration'),
            'access_named_donor_reconciliation' => $this->hasPermission('view_named_contributions') || $this->hasPermission('access_named_donor_reconciliation'),
            default => $this->hasPermission($permission),
        };
    }

    public function effectiveGivingPermissions(): array
    {
        if (! config('features.giving')) {
            return [];
        }

        return array_values(array_filter(
            self::GIVING_PERMISSIONS,
            fn (string $perm) => $this->hasGivingPermission($perm)
        ));
    }

    public function resolvedCommunicationPreferences(): array
    {
        $defaults = [
            'contribution_recorded' => true,
            'pledge_reminders' => true,
            'event_updates' => true,
            'newsletters' => false,
            'email' => true,
            'receipt_delivery' => 'portal',
        ];

        return array_merge($defaults, is_array($this->communication_preferences) ? $this->communication_preferences : []);
    }

    public static function validRole(string $role): bool
    {
        return in_array($role, self::ROLES, true);
    }

    public static function validStatus(string $status): bool
    {
        return in_array($status, self::STATUSES, true);
    }
}
