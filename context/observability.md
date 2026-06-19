# Observability Context

Status: DRAFT

## Logs

- Laravel logging config exists in `config/logging.php`.
- Local `composer dev` runs Laravel Pail for log streaming.
- Do not log secrets, payment credentials, raw webhook secrets, bank account details, or private documents.

## Metrics

No metrics stack was discovered. Candidate business metrics:

- Booking creation, payment success/failure, pending payment expiry.
- Expert approval/rejection, appointment approval/rejection/completion.
- Reschedule/refund/support case volume and resolution time.
- Realtime notification/message delivery failures.

## Alerts

No alerting configuration was discovered. Candidate alert triggers:

Production alerting ownership, thresholds, and escalation path require operational review.

- Midtrans notification failures or high payment sync failures.
- Queue failures.
- Reverb/broadcast failures.
- Meilisearch unavailable for expert search.
- Elevated 5xx rate on booking/payment routes.

## Smoke Checks

- Landing page loads.
- Expert listing/search loads.
- User can log in and view dashboard/bookings.
- Expert can log in and view dashboard/appointments.
- Admin can view dashboard/support queue.
- Midtrans webhook endpoint is reachable in target environment.

## Dashboards

No external dashboard was discovered. Admin dashboard exists in the app and may expose operational summaries, but production health dashboards need separate planning.
