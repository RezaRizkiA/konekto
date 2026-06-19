# Operations Context

Status: DRAFT

## Maintenance

- Keep Composer and npm dependencies current through intentional upgrades.
- For production, define and verify database backup requirements before migrations.
- For production, define monitoring for queue, scheduler, Reverb, Meilisearch, and payment webhook health.
- Review stale support/refund/reschedule cases regularly.

## Dependency Upgrades

- For PHP packages, inspect `composer.json` and `composer.lock`, run dependency update intentionally, then run backend tests.
- For JS packages, inspect `package.json` and `package-lock.json`, run install/update intentionally, then run `npm run build`.
- High-risk upgrades: Laravel, Inertia, Vue, Vite, Tailwind, Spatie Permission, Scout/Meilisearch, Reverb/Echo, Midtrans client code.

## Incident Response

- Payment/refund incident: pause risky retries if needed, preserve webhook payload evidence without exposing secrets, reconcile transaction state, notify stakeholders.
- Booking lifecycle incident: identify affected appointments, freeze unsafe transitions if needed, repair state with audit trail.
- Realtime/search incident: degrade gracefully to page refresh/manual lookup where possible.

## Postmortem

- Document timeline, affected users/appointments/transactions, root cause, detection gap, mitigation, prevention actions, owner, and due dates.
- Durable lessons should update `context/` through `context-updater` after human review.
