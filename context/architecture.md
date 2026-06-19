# Architecture Context

Status: APPROVED

## Stack

- Backend: PHP 8.2+, Laravel 12, Eloquent ORM, Breeze-scaffolded Laravel session authentication, Sanctum, Spatie Permission.
- Frontend: Vue 3, Inertia.js 2, TypeScript, Vite 7, SSR entry at `resources/js/ssr.ts`.
- Styling: Tailwind CSS 4 via `@tailwindcss/vite`, forms plugin, Inter dan Plus Jakarta Sans font.
- Realtime/search/payments: Laravel Reverb/Echo, Pusher client, Scout + Meilisearch, Midtrans API wrappers.
- Tooling: Composer, npm, PHPUnit 11, Laravel Pint available.

## Architecture Pattern

Laravel monolith with Inertia-powered Vue pages. HTTP routes render Inertia pages and call Laravel controllers/actions/services. Domain behavior is organized mostly into single-purpose action classes under `app/Actions`, support helpers under `app/Support`, and gateway/service classes under `app/Services`.

## Folder Map

- `routes/web.php`, `routes/admin.php`, `routes/auth.php`: public, authenticated, role-based, admin, and auth routes.
- `app/Http/Controllers`: route handlers grouped by Admin, Auth, Booking, Expert, Guest, Payment, User.
- `app/Actions`: workflow/business operations for Auth, Bookings, Experts, Guest, Payments.
- `app/Models`: Eloquent entities for users, experts, appointments, payments, notifications, support, reviews, and client/company structures.
- `app/Enums`: status/type enums for appointment, payment, expert, client, notification, payout, participant, and related domains.
- `app/Http/Requests`: validation and input normalization.
- `app/Http/Resources`: response shaping for booking and expert pages.
- `resources/js/Pages`: Inertia pages grouped by Admin, Auth, Bookings, Experts, Guest, Profile, User.
- `resources/js/Components`: shared and domain-specific Vue components.
- `resources/js/types`, `resources/js/Schemas`: TypeScript types and client-side schemas.
- `database/migrations`, `database/seeders`, `database/factories`: database structure and seed data.
- `tests/Feature`: feature tests exist around auth, booking, payments, realtime, expert search, and dashboard.

## Execution Model

- Laravel handles HTTP routes and session auth.
- Vite serves/builds frontend assets; production build includes client build and SSR build.
- Queue worker is used in local scripts; production queue worker topology requires operational review.
- Scheduler and Reverb are included in `npm run start`; production scheduler host and Reverb process topology require operational review.
- Meilisearch is used locally by `npm run start` and Scout integration; production Meilisearch deployment and indexing behavior require operational review.
- Midtrans notification endpoint receives payment callbacks.

## Data Model Direction

Core entities include User, Expert, Category/SubCategory/Skill, ConsultationPackage, ExpertAvailability, Appointment, AppointmentParticipant, Transaction, Topup, Payout, BalanceTransaction, PlatformFee, Notification, Review, AppointmentMessage, AppointmentPreparation, AppointmentDeliverable, AppointmentOutcome, AppointmentAuditEvent, AppointmentSessionArtifact, AppointmentSupportCase, AppointmentRefundRequest, and AppointmentRescheduleRequest.

Client, Team, Employee, EmployeeInvitation, EmployeeBudgetUsage, and ClientBalance exist in the schema and models but need product review under the current B2C positioning.

## Constraints

- Do not assume `context/` is approved until status is changed by a human.
- Keep route/model enum contracts stable when touching booking, payment, or appointment lifecycle.
- Payment, refund, auth, role, and production deployment changes require security review.
- Production queue, scheduler, Reverb, Meilisearch, deployment, rollback, and alerting decisions require operational review.
- Avoid reading or editing generated/dependency directories by default.
