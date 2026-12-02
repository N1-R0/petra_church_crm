# Phase 1 attendance notifications

## Implemented workflows

- Existing-member check-ins remain silent.
- A first-time attendee registration creates a `first_time` attendance record, then dispatches notifications only after the registration transaction commits.
- The attendee receives one welcome email that clearly states no portal login was created.
- The session creator and authorized General Admin, Secretariat, attendance, and onboarding recipients receive one privacy-minimized operations alert.
- A real transition to `closed` sends one consolidated report per recipient with total attendance, existing-member count, first-time count, and check-in method totals.
- Repeating `status=closed` does not resend the report. Reopening and closing increments the closure sequence and creates a new report snapshot.
- A secure authenticated attendance-register page is linked from each report and from the attendance-session list.

## Reliability and idempotency

`notification_deliveries` records the event key, notification type, recipient, queue time, sent/failed status, and non-sensitive metadata. Unique event keys prevent duplicate logical deliveries, including concurrent close requests.

Attendance and existing non-security Laravel notifications implement `ShouldQueue`, dispatch after commit, and use the `mail-essential` or `mail-operational` database queues. Notification sent/failed events update the delivery ledger.

## Scheduler and queue processing

The Laravel scheduler now:

- drains `mail-essential`, `mail-operational`, and `default` database queues every minute using a bounded `queue:work --stop-when-empty` process;
- runs the existing Outreach 24-hour reminder command hourly with overlap and single-server protection.

Vercel Cron calls `GET /internal/cron/schedule` every minute. The endpoint requires the bearer token supplied from `CRON_SECRET` and uses an application lock to prevent overlapping scheduler invocations.

## Deployment

1. Set `QUEUE_CONNECTION=database`.
2. Set a long random `CRON_SECRET` in the deployment environment. Vercel automatically sends it as `Authorization: Bearer <CRON_SECRET>` to cron requests.
3. Configure working SMTP credentials.
4. Deploy the application, then run:

   ```bash
   php artisan migrate --force
   php artisan optimize:clear
   ```

5. Confirm the schedule and event wiring:

   ```bash
   php artisan event:list
   php artisan schedule:list
   ```

6. Run the tests:

   ```bash
   php artisan test --filter=AttendanceNotificationTest
   php artisan test --filter=GivingActivityNotificationContentTest
   ```

## Operational notes

- Do not set `QUEUE_CONNECTION=sync` in production; that would send mail inside web requests.
- Keep the cron endpoint secret out of logs and source control.
- The welcome message is transactional and does not depend on promotional consent.
- Administrative emails intentionally exclude age, address, and the named attendance register.
- The report link is authenticated and limited to authorized attendance roles.
