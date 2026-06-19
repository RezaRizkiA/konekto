# Testing Context

Status: APPROVED

## Commands

- Backend tests: `php artisan test`
- Composer test script: `composer test`
- Frontend typecheck/build: `npm run build`
- Dev Vite only: `npm run dev`
- Full local start command: `npm run start`
- Laravel combined dev command: `composer dev`

## Test Locations

- `tests/Feature/Auth`: auth and registration verification.
- `tests/Feature/Booking`: booking lifecycle, decisions, messages, preparation, outcomes, email verification, index, sessions.
- `tests/Feature/Payment`: Midtrans payment behavior.
- `tests/Feature`: expert search/filter, realtime broadcasting, user dashboard.
- `tests/Unit`: minimal unit coverage currently discovered.

## Required Coverage

- Booking/payment/auth/role changes need feature coverage for happy path, validation failure, authorization failure, and lifecycle edge cases.
- Realtime changes need payload/channel authorization checks.
- Expert discovery/search changes need filter/search tests and Meilisearch-aware handling.
- UI-only changes should run `npm run build` when feasible.

## Verification Rules

- Backend-only narrow change: targeted `php artisan test --filter=<TestName>` plus broader suite if lifecycle/payment/auth changed.
- Frontend-only narrow change: `npm run build`.
- Full-stack booking/payment/realtime change: targeted backend feature tests and `npm run build`; run full `php artisan test` if feasible.
- Documentation/context-only change: no build/test required; inspect diff.

## Known Gaps

- No discovered frontend unit or e2e test script.
- CI workflow files were not discovered.
