---
name: laravel-adapter
description: Laravel 12 backend lens for Konekto routes, controllers, actions, models, migrations, queues, policies, resources, and backend tests.
---

# laravel-adapter

Status: DRAFT

## When to Use

- Backend work in `routes/`, `app/Http`, `app/Actions`, `app/Models`, `app/Enums`, `app/Policies`, `app/Services`, `app/Support`, `database/`, or `tests/Feature`.
- Changes to validation, authorization, persistence, queues, notifications, events, resources, or Laravel config.
- Backend verification and regression planning.

## Required Context

- `context/architecture.md`
- `context/backend-rules.md`
- `context/testing.md`
- Add `context/domain-rules.md` for booking, payment, roles, or appointment lifecycle.
- Add `context/security.md` for auth, permissions, secrets, payments, files, or production risk.

## Rules

- Follow Laravel conventions and existing project organization.
- Prefer thin controllers where existing actions or services support it; place workflow/business behavior in `app/Actions/<Domain>` when matching patterns exist.
- Use `app/Http/Requests` for validation and input normalization.
- Use PHP enums from `app/Enums` instead of string literals when an enum exists.
- Use Eloquent relationships, casts, policies, resources, events, and notifications already present in the codebase.
- Use transactions for multi-write booking, payment, refund, support, or lifecycle operations where partial writes would be harmful.
- Preserve appointment audit/logging patterns when lifecycle state changes.
- Do not introduce schema changes without migrations and relevant lifecycle/authorization tests.

## Verification

- Narrow backend change: targeted `php artisan test --filter=<TestName>`.
- Broader backend or lifecycle change: `php artisan test` or `composer test` when feasible.
- Backend changes that affect frontend props/routes should also consider `npm run build`.

## Review Checklist

- Routes are protected by the correct middleware and policies.
- Validation rejects malformed, unauthorized, or stale state transitions.
- Model relationships/casts/enums match migrations.
- Multi-step writes are atomic or recoverable.
- Tests cover happy path, failure path, authorization, and lifecycle edge cases.
