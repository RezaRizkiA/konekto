# Backend Rules

Status: APPROVED

## Conventions

- Follow Laravel conventions for controllers, form requests, policies, resources, models, notifications, events, and service providers.
- Prefer existing action classes in `app/Actions/<Domain>` for workflow/business logic rather than bloating controllers.
- Use `app/Support` helpers for reusable workflow/status/payload logic.
- Use PHP enums in `app/Enums` for status/type fields instead of string literals when an enum exists.
- Use `app/Http/Requests` for validation and input preparation.
- Use `app/Http/Resources` for structured data passed to Inertia where matching resources already exist.

## Authorization

- Auth uses Breeze-scaffolded Laravel session auth plus Spatie roles.
- Role middleware is already used for `admin`, `user`, and `expert`.
- Appointment authorization has `AppointmentPolicy`; use policies or explicit ownership checks for appointment resources.
- Expert dashboard routes require expert onboarding and approval middleware.

## Persistence

- Use Eloquent relationships and casts defined on models.
- Migrations are the source of schema truth.
- For multi-step booking/payment/refund/support changes, use transactions where partial writes would be harmful.
- Keep audit/event records for appointment lifecycle changes when existing support classes/actions do so.
- Do not introduce schema changes without migration tests or at least targeted feature coverage for affected lifecycle.

## API/Response Contracts

- Public routes mostly render Inertia pages.
- Payment callback route is a server endpoint and must remain compatible with Midtrans notification payloads.
- Realtime payloads are centralized in support classes such as `AppointmentRealtimePayload`.
- Sanitize rich text through existing sanitizer support before storing/rendering untrusted content.

## Tests

- Use `php artisan test` or `composer test` for backend feature coverage.
- Booking/payment/realtime/auth changes should run targeted feature tests and preferably the full backend suite.
- Add or update feature tests for lifecycle, authorization, validation, and payment edge cases.
