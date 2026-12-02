<?php

namespace App\Services;

class PermissionRegistry
{
    public const ROLES = [
        'general_admin' => 'General Admin',
        'finance_admin' => 'Finance Admin',
        'accounts_officer' => 'Accounts Officer',
        'lead_pastor' => 'Lead Pastor',
        'pastor' => 'Pastor',
        'secretariat' => 'Secretariat',
        'outreach_officer' => 'Outreach Officer',
        'staff' => 'Staff',
        'member' => 'Member',
    ];

    public const LEGACY_ROLE_MAP = [
        'admin' => 'general_admin',
        'finance' => 'finance_admin',
    ];

    public const PERMISSION_GROUPS = [
        'SYSTEM' => [
            'manage_users' => 'Manage system users and invitations',
            'manage_roles' => 'Manage roles and permissions',
            'manage_member_accounts' => 'Manage member portal accounts',
            'view_audit_log' => 'View immutable audit logs',
            'manage_privacy' => 'Manage privacy requests and DPIAs',
            'manage_system_settings' => 'Manage system settings',
        ],
        'MEMBERS' => [
            'view_members' => 'View member directory',
            'create_members' => 'Create new member profiles',
            'update_members' => 'Update member profiles and photos',
            'link_member_accounts' => 'Link member profiles to user accounts',
            'view_member_profile' => 'View individual member profiles',
            'view_member_pastoral_history' => 'View member pastoral support history',
        ],
        'ATTENDANCE' => [
            'manage_attendance' => 'Create, open, close, and manage attendance sessions',
            'view_attendance_reports' => 'View named attendance registers and reports',
            'receive_attendance_reports' => 'Receive consolidated close-of-session attendance reports',
            'manage_member_onboarding' => 'Coordinate first-time attendee and new-member onboarding',
        ],
        'OUTREACH' => [
            'view_outreach_dashboard' => 'View Outreach dashboard and funnel',
            'manage_outreach_sessions' => 'Create, edit, schedule, and duplicate outreach sessions',
            'capture_outreach_contacts' => 'Capture outreach contacts in field mode',
            'view_outreach_contacts' => 'View outreach contacts and encounter history',
            'assign_outreach_followups' => 'Assign outreach follow-ups',
            'complete_outreach_followups' => 'Update and complete outreach follow-ups',
            'convert_outreach_contact' => 'Convert outreach contacts to church members',
            'send_outreach_broadcasts' => 'Send consent-governed promotional outreach broadcasts',
        ],
        'PRAYER_AND_TESTIMONIES' => [
            'submit_prayer_request' => 'Submit personal prayer requests',
            'view_prayer_requests' => 'View prayer request inbox and operational queue',
            'view_restricted_prayer_details' => 'View restricted pastoral prayer text and notes',
            'assign_prayer_requests' => 'Assign and route prayer requests',
            'update_prayer_requests' => 'Update prayer request status and follow-up',
            'export_prayer_requests' => 'Export filtered prayer request CSV/PDF reports',
            'submit_testimony' => 'Submit testimonies',
            'view_testimonies' => 'View internal testimonies',
            'review_testimonies' => 'Review, approve, decline, and redact testimonies',
            'export_testimonies' => 'Export filtered testimony CSV/PDF reports',
        ],
        'FINANCE' => [
            'view_own_giving' => 'View own member giving and statements',
            'submit_own_contribution' => 'Submit self-reported contributions',
            'view_finance_dashboard' => 'View Finance Portal overview',
            'view_named_contributions' => 'View named donor contribution records',
            'record_contribution' => 'Record contributions (member, external, anonymous)',
            'verify_contribution' => 'Verify and reconcile contributions',
            'dispute_contribution' => 'Mark contributions as disputed and resolve disputes',
            'correct_contribution' => 'Correct contributions with auditable reason',
            'reverse_contribution' => 'Reverse contributions with mandatory reason',
            'manage_pledges' => 'Manage church pledges and campaigns',
            'export_finance_reports' => 'Export authorized finance CSV/PDF reports',
            'manage_finance_configuration' => 'Manage contribution types and payment methods',
        ],
    ];

    public static function allPermissions(): array
    {
        $all = [];
        foreach (self::PERMISSION_GROUPS as $perms) {
            foreach (array_keys($perms) as $perm) {
                $all[] = $perm;
            }
        }

        return $all;
    }

    public static function canonicalRole(?string $role): string
    {
        if (! $role) {
            return 'member';
        }

        return self::LEGACY_ROLE_MAP[$role] ?? $role;
    }

    public static function defaultPermissionsForRole(string $role): array
    {
        $canonical = self::canonicalRole($role);

        return match ($canonical) {
            'general_admin' => [
                'manage_users',
                'manage_roles',
                'manage_member_accounts',
                'view_audit_log',
                'manage_privacy',
                'manage_system_settings',
                'view_members',
                'create_members',
                'update_members',
                'link_member_accounts',
                'view_member_profile',
                'manage_attendance',
                'view_attendance_reports',
                'receive_attendance_reports',
                'manage_member_onboarding',
                'view_outreach_dashboard',
                'manage_outreach_sessions',
                'capture_outreach_contacts',
                'view_outreach_contacts',
                'assign_outreach_followups',
                'complete_outreach_followups',
                'convert_outreach_contact',
                'send_outreach_broadcasts',
                // Deliberately NO Finance permissions and NO view_restricted_prayer_details by default
            ],
            'finance_admin' => [
                'view_members',
                'view_member_profile',
                'view_finance_dashboard',
                'view_named_contributions',
                'record_contribution',
                'verify_contribution',
                'dispute_contribution',
                'correct_contribution',
                'reverse_contribution',
                'manage_pledges',
                'export_finance_reports',
                'manage_finance_configuration',
            ],
            'accounts_officer' => [
                'view_members',
                'view_member_profile',
                'view_finance_dashboard',
                'view_named_contributions',
                'verify_contribution',
                'dispute_contribution',
            ],
            'lead_pastor' => [
                'view_members',
                'create_members',
                'view_member_profile',
                'view_member_pastoral_history',
                'view_outreach_dashboard',
                'view_outreach_contacts',
                'assign_outreach_followups',
                'complete_outreach_followups',
                'convert_outreach_contact',
                'view_prayer_requests',
                'view_restricted_prayer_details',
                'assign_prayer_requests',
                'update_prayer_requests',
                'export_prayer_requests',
                'view_testimonies',
                'review_testimonies',
                'export_testimonies',
            ],
            'pastor' => [
                'view_members',
                'create_members',
                'view_member_profile',
                'view_member_pastoral_history',
                'view_outreach_dashboard',
                'view_outreach_contacts',
                'assign_outreach_followups',
                'complete_outreach_followups',
                'convert_outreach_contact',
                'view_prayer_requests',
                'view_restricted_prayer_details',
                'assign_prayer_requests',
                'update_prayer_requests',
                'view_testimonies',
                'review_testimonies',
            ],
            'secretariat' => [
                'view_members',
                'view_member_profile',
                'view_attendance_reports',
                'receive_attendance_reports',
                'manage_member_onboarding',
                'view_prayer_requests',
                'assign_prayer_requests',
                'update_prayer_requests',
                'export_prayer_requests',
                'view_testimonies',
                'review_testimonies',
                'export_testimonies',
                // NO view_restricted_prayer_details by default, NO Finance
            ],
            'outreach_officer' => [
                'view_outreach_dashboard',
                'manage_outreach_sessions',
                'capture_outreach_contacts',
                'view_outreach_contacts',
                'assign_outreach_followups',
                'complete_outreach_followups',
                'convert_outreach_contact',
                // NO Users, NO Audit Log, NO Finance, NO Prayer
            ],
            'staff' => [
                'view_members',
                'create_members',
                'update_members',
                'view_member_profile',
                // Strictly minimal default: Finance, Outreach, and Pastoral require explicit grant
            ],
            'member' => [
                'view_own_giving',
                'submit_own_contribution',
                'submit_prayer_request',
                'submit_testimony',
            ],
            default => [],
        };
    }
}
