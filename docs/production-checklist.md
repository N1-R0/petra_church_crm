# Production checklist

## Before deployment

- [ ] Verify `/images/petra-logo.png` is present in `public/images/petra-logo.png`.
- [ ] Confirm `APP_NAME="Petra Church CRM"` and `APP_ORGANIZATION_NAME` in production environment variables.
- [ ] Set `FEATURE_GIVING=true` (and optional `GIVING_PRIVACY_THRESHOLD=5`, `PASTOR_AGGREGATE_GIVING_ACCESS=false`).
- [ ] Use a pooled, TLS-enabled Supabase PostgreSQL connection (`DB_SSLMODE=require`).
- [ ] Generate separate `APP_KEY` values for Preview and Production.
- [ ] Set `APP_DEBUG=false` and `LOG_CHANNEL=stderr`.
- [ ] Run `php artisan test`, `npm run build`, and `php vendor/bin/pint --test`.
- [ ] Run `php artisan migrate --force` once in a controlled release step after verifying a fresh database backup.
- [ ] Seed `ContributionTypeSeeder` (`php artisan db:seed --class=ContributionTypeSeeder --force`).
- [ ] Confirm the Vercel `/health` endpoint returns `"service": "Petra Church CRM"`.

## Security, Giving & Privacy Governance

- [ ] Review and approve the `Giving and Contribution Tracking` DPIA entry (`DRAFT – REQUIRES ORGANIZATIONAL REVIEW`) in `/privacy`.
- [ ] Confirm explicit assignment of `finance` role or granular `giving_permissions` before granting named donor reconciliation (`access_named_donor_reconciliation`).
- [ ] Verify Mailtrap or production transactional SMTP credentials (`MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`) via environment variables.
- [ ] Never use real member or giving data in Preview deployments.
