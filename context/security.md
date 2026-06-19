# Security Context

Status: APPROVED

## Auth and Authorization

- Breeze-scaffolded Laravel session auth is used for web routes.
- Spatie Permission roles include at least `admin`, `user`, `client_owner`, and `expert`.
- Middleware gates admin, user, and expert routes.
- Expert access depends on onboarding and approval middleware.
- Appointment access should use policies/ownership checks for all participant resources.

## Secrets

- Do not read or store `.env` values in context or shared state.
- Payment gateway, database, mail, broadcast, and search secrets must remain environment-managed.
- Never commit tokens, private keys, Midtrans credentials, Pusher keys, or production database data.

## Data Protection

- Sensitive surfaces include user profiles, expert bank accounts, payment/transaction records, meeting links, messages, preparation documents, deliverables, support cases, and reviews.
- File download routes must preserve ownership/participant authorization.
- Rich text and uploaded content require sanitization/validation.
- Auditability is important for appointment status, refund, support, and reschedule decisions.

## Dependency and CI Security

- Composer and npm lockfiles exist and should be changed intentionally.
- Use package manager audit/review when upgrading dependencies.
- No CI workflow was discovered; adding CI should use least-privilege permissions and avoid leaking secrets.

## Security Review Triggers

- Auth, roles, middleware, policies, or onboarding gates.
- Payment, refund, payout, transaction, or balance behavior.
- Midtrans webhook validation/signature, refund, payout, and bank account changes.
- File upload/download or rich text rendering.
- Broadcast channel authorization or realtime payload exposure.
- Production deploy, secrets, logging, or database migration with user data risk.
