# Petra Church CRM — Staging Readiness, Role Architecture & Operations Guide

## 1. Role & Permission Architecture (`PermissionRegistry`)
- **9 Application Roles** (with backward-compatible mapping from `admin` -> `general_admin` and `finance` -> `finance_admin`):
  - `general_admin` (**General Admin**): Users, Roles, Member Accounts, Audit Log, Privacy, Members, Outreach. **Denied Finance Portal, named donor records, and restricted prayer text by default.**
  - `finance_admin` (**Finance Admin**): Full Finance Portal (`/finance`), named donor records, record/verify/dispute/correct/reverse contributions, pledges, exports, finance config. **Denied Users/Audit Log and restricted prayer details.**
  - `accounts_officer` (**Accounts Officer**): Finance Overview, Pending Verification, Reconciliation, verify/dispute assigned contributions. **Denied Users, reversals, and restricted prayer details.**
  - `lead_pastor` (**Lead Pastor**): Prayer Inbox, Assigned Requests, Follow-Ups, Testimonies, Member Pastoral History, Outreach. **Denied Finance Portal and named Giving.**
  - `pastor` (**Pastor**): Assigned Prayer Requests, Follow-Ups, Testimonies, Member Pastoral History, Outreach. **Denied Finance Portal and named Giving.**
  - `secretariat` (**Secretariat**): Operational Prayer Inbox routing, filtered Prayer Session exports, Testimonies review/export. **Restricted prayer text redacted (`Restricted Prayer Request`) unless explicitly granted; denied Finance Portal.**
  - `outreach_officer` (**Outreach Officer**): Assigned Sessions, Field Capture (`/outreach/field-capture`), Assigned Contacts, My Follow-Ups. **Denied Users, Audit Log, Finance, and restricted Prayer details.**
  - `staff` (**Staff**): Basic Member directory only unless explicitly granted additional permissions.
  - `member` (**Member**): Member Portal (`/portal`), My Giving (`/my-giving`), My Pledges, Statements & Receipts, `/connect` Prayer/Testimony submission.

## 2. Finance Privacy Model & Dedicated Finance Portal (`/finance`)
- **Dedicated Route Prefix**: `/finance` (`finance.overview`, `finance.contributions`, `finance.pending`, `finance.reconciliation`, `finance.pledges`, `finance.reports`, `finance.settings`).
- **Currency**: Fixed-precision `NGN` (`₦`) via shared formatters.
- **Query & Prop Isolation**: `DashboardController` and `MemberController::show()` omit `donations` and `givingYtd` from Inertia props for all non-finance users. Named donor access logs `named_contribution_accessed`.

## 3. Unified Prayer & Testimony Platform (`/connect` & `/pastoral`)
- **Public & Member Entry Point**: `GET /connect`, `POST /connect` supports Prayer Requests, Testimonies, and Pastoral Follow-Up Requests. Authenticated Members are linked strictly via `$request->user()->member_id`.
- **Safe Email Notifications**: `NewPrayerRequestNotification` notifies `lead_pastor`, assigned `pastor`, and `secretariat` with reference code and confidentiality level only — never full prayer text.
- **Exports**: Filtered CSV and pure-PHP branded PDF exports (`/pastoral/prayers/export`, `/pastoral/testimonies/export`) exclude phone, email, address, internal notes, and IDs in Prayer Session mode, and record `prayer_export_generated` / `testimony_exported`.
- **Testimonies**: Never auto-published; publication requires explicit `publication_consent` + authorized review approval.

## 4. Field Outreach & Two-Person Team Model (`/outreach/field-capture`)
- **Officer Field Capture**: Derives `captured_by` strictly from `$request->user()->id`.
- **Two-Person Team Warning**: Displays `Staffing Attention Required (Recommended: 2 or more officers)` when `< 2` officers are assigned to a session, without blocking capture.
- **Session Notifications & 24h Reminders**: `OutreachSessionScheduledNotification` + `php artisan petra:outreach-reminders` (skips cancelled sessions).
- **Quality Indicators**: Tracks `validContactRate`, `duplicateRate`, `consentCompleteRate`, and `conversionRate` without any individual officer leaderboard.

## 5. Feature Flags
- `FEATURE_OUTREACH=true` -> `config('features.outreach')`
- `FEATURE_PRAYER=true` -> `config('features.prayer')`
- `FEATURE_TESTIMONIES=true` -> `config('features.testimonies')`
- `FEATURE_GIVING=true` -> `config('features.giving')`
- `FEATURE_FINANCE_PORTAL=true` -> `config('features.finance_portal')`

## 6. Staging Environment Setup, Deployment & Rollback
1. Provision a **separate** Supabase PostgreSQL database, separate Vercel project/preview environment, separate `APP_KEY`, and separate Mailtrap sandbox (never copy production data).
2. Configure `.env` from `.env.example` (`APP_ENV=staging`, `APP_DEBUG=false`).
3. Run forward-only migrations on staging:
   ```bash
   php artisan migrate --force
   php artisan db:seed --class=StagingSeeder --force
   ```
4. **Rollback Plan**: Because migrations are forward-only, roll back application deployments via Vercel instant rollback to the prior deployment while keeping database schemas intact; never run `migrate:fresh`, `db:wipe`, or `migrate:rollback` in staging/production.

## 7. Staging Acceptance Checklist & Unresolved Organizational Decisions
- [ ] Confirm `public/images/petra-logo.png` is present in staging/production bundle.
- [ ] Ratify retention schedules and the 6 draft DPIAs at `/privacy` (`DRAFT – REQUIRES ORGANIZATIONAL REVIEW`).
- [ ] Confirm DPO identity, legal entity name, postal address, and privacy contact email.
- [ ] Confirm production `finance_admin`, `accounts_officer`, `lead_pastor`, `secretariat`, and `outreach_officer` user assignments.
