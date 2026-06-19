---
name: spatie-permission-adapter
description: Role, permission, middleware, and policy lens for Konekto's Spatie Permission based authorization model.
---

# spatie-permission-adapter

Status: DRAFT

## When to Use

- Changes involving roles, permissions, route middleware, policies, onboarding gates, admin/user/expert access, or legacy client owner/employee access.
- Review of authorization boundaries for appointment, payment, support, document, deliverable, or admin workflows.

## Required Context

- `context/backend-rules.md`
- `context/domain-rules.md`
- `context/security.md`
- `context/testing.md`

## Rules

- Use existing Spatie role middleware patterns for route groups.
- Known roles include `admin`, `user`, `expert`, and `client_owner`; current B2C product direction means client/company roles need human review before expansion.
- Expert routes depend on onboarding and approval middleware where applicable.
- Appointment and participant-owned resources require ownership/policy checks.
- Admin operations must stay restricted to `role:admin`.
- Do not broaden access as a convenience fix.

## Verification

- Add or run authorization-focused feature tests for protected routes and state-changing operations.
- Use targeted `php artisan test --filter=<TestName>` for the touched workflow.

## Review Checklist

- Unauthorized users cannot access or mutate protected resources.
- Verified/authenticated requirements are preserved.
- Expert onboarding/approval gates remain intact.
- Admin-only decisions remain admin-only.
- Tests cover wrong-role and non-owner cases.
