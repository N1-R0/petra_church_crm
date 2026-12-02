# Data model

The schema preserves core church CRM entities while normalizing relationships for PostgreSQL and extending the Giving & Member Portal architecture via forward-only migrations.

```mermaid
erDiagram
  USERS ||--o| MEMBERS : linked_profile
  HOUSEHOLDS ||--o{ MEMBERS : contains
  MEMBERS }o--o{ MINISTRY_GROUPS : participates
  MEMBERS ||--o{ ATTENDANCE_RECORDS : records
  DEVOTION_SESSIONS ||--o{ ATTENDANCE_RECORDS : receives
  CONTRIBUTION_TYPES ||--o{ DONATIONS : classifies
  MEMBERS ||--o{ DONATIONS : contributes
  PLEDGES ||--o{ DONATIONS : fulfilled_by
  MEMBERS ||--o{ PLEDGES : commits
  MEMBERS ||--o{ CONTRIBUTION_DISPUTES : submits
  DONATIONS ||--o{ CONTRIBUTION_DISPUTES : references
  MEMBERS ||--o{ USER_INVITATIONS : provisioned_by
  MEMBERS ||--o{ COMMUNICATIONS : receives
  MEMBERS ||--o{ PASTORAL_NOTES : has
  USERS ||--o{ PASTORAL_NOTES : authors
  USERS ||--o{ NOTIFICATIONS : receives
  USERS ||--o{ AUDIT_LOGS : performs
```

## Core tables

- `users`: authenticated accounts (`admin`, `finance`, `pastor`, `staff`, `member`) with optional `member_id` link, granular `giving_permissions` JSON array, and `communication_preferences`.
- `user_invitations`: UUID-keyed one-time onboarding invitations with hashed tokens (`token_hash`), optional `member_id`, `giving_permissions`, `send_count`, `last_sent_at`, and `delivery_status`.
- `households`: shared family/unit context.
- `members`: member identity, contact, membership, care, and lifecycle fields; exposes deterministic `donor_alias` (`DNR-XXXXXX`) and `maskedName()` helpers.
- `ministry_groups` and `ministry_group_member`: ministry/branch metadata and participation.
- `devotion_sessions`: dated QR-enabled attendance services/events.
- `attendance_records`: member or guest participation with duplicate check-in prevention.
- `contribution_types`: controlled Giving categories (`Tithe`, `Offering`, `Special Offering`, `Building Fund`, `Welfare / Benevolence`, `Missions / Outreach`, `Youth / Ministry Seed`, `Thanksgiving`, `Pledge Payment`, `Other Approved Church Contribution`).
- `donations`: contribution ledger storing fixed-precision `numeric(12,2)` amounts in `NGN`, `contribution_type_id`, `contribution_type`, `service_id`, `pledge_id`, `is_anonymous`, `payment_method`, `external_reference`, `receipt_number`, `verification_code`, `status` (`Pending`, `Verified`, `Reversed`, `Cancelled`), `recorded_by`, `verified_by`, `verified_at`, `reversed_by`, `reversed_at`, `reversal_reason`, and `correction_history`.
- `pledges`: member pledge commitments in `NGN` (`pledged_amount`, `amount_paid`, `start_date`, `due_date`, `status`) automatically recalculated from verified contributions.
- `contribution_disputes`: member-submitted missing/incorrect contribution inquiries routed for finance review without mutating verified ledger records directly.
- `communications`: outbound and logged communication history.
- `pastoral_notes`: confidential pastoral care notes.
- `dpia_register` & `privacy_requests`: NDPA 2023 / GDPR governance and Data Protection Impact Assessment tracking.
- `notifications`: in-app member and staff notifications.
- `audit_logs`: immutable-style event trail with automatic redaction of sensitive credentials/tokens.
