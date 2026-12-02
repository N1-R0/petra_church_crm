# Verification record

Verification was updated for the **Petra** brand and **Giving & Contribution Tracking Module**.

## Automated & Build Verification

- **Petra Monochrome Theme & Branding**:
  - Verified `/images/petra-logo.png` asset integration across Login, Sidebar, Invitation Acceptance, OTP Challenge, Password Reset, Member Portal, Statements, Receipts, Privacy/Terms, and Transactional Emails.
  - Verified removal of obsolete visible `MFM Youth Church CRM`, `MFM Youth Church`, `Ogba Youth Church`, `Shepherd`, and `Grace Community Church` branding.
  - Verified Inertia progress bar configuration (`color: '#111111'`, `showSpinner: false`) and monochrome CSS variables (`--brand-primary: #0a0a0a`, etc.) with dark mode preservation.
- **Giving & Contribution Tracking Module (`FEATURE_GIVING=true`)**:
  - Verified server-side feature flag enforcement (`config('features.giving')`) returning `404` when disabled.
  - Verified Nigerian Naira (`NGN` / `₦`) currency formatting (`Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' })`) and server-side validation rejecting non-NGN currencies and non-positive amounts.
  - Verified role & granular permission matrix across `member`, `admin`, `finance`, `pastor`, and `staff` accounts.
  - Verified donor alias masking (`DNR-XXXXXX`), minimum-group privacy threshold (`<5` contributors aggregated), audited named reconciliation (`?named=1`), verification, audited corrections with history, non-destructive reversals, pledge fulfilment recalculations, member disputes, and `MemberAccountReadyNotification` onboarding flow.

## Validation Commands

```bash
php artisan optimize:clear
php artisan route:list
php artisan test
php vendor/bin/pint --test
npm run build
```
