---
name: vue-inertia-adapter
description: Vue 3 + Inertia + TypeScript lens for Konekto pages, components, props, Ziggy routes, SSR builds, and frontend workflow states.
---

# vue-inertia-adapter

Status: DRAFT

## When to Use

- Work in `resources/js/Pages`, `resources/js/Components`, `resources/js/types`, `resources/js/Schemas`, `resources/js/composables`, or Inertia response props.
- Changes to Vue pages, component composition, TypeScript contracts, Ziggy routes, SSR behavior, form state, realtime UI updates, or frontend build issues.

## Required Context

- `context/architecture.md`
- `context/frontend-rules.md`
- `context/ui-visual-rules.md`
- `context/testing.md`
- Add `context/domain-rules.md` for booking/payment/appointment UI behavior.

## Rules

- Use existing Inertia page organization under `resources/js/Pages`.
- Prefer existing reusable components under `resources/js/Components`, especially `UI`, `Shared`, `DataTable`, `Bookings`, `Experts`, and `Dashboard`.
- Both `resources/js/Composables` and `resources/js/composables` currently exist; inspect nearby files before creating a new composable.
- Keep TypeScript prop contracts aligned with Laravel resources and Inertia responses.
- Use existing Ziggy route helper patterns rather than hard-coded route strings when applicable.
- Preserve loading, disabled, empty, error, and success states for workflow actions.
- Avoid optimistic UI for payment, refund, reschedule, or destructive operations unless server confirmation and rollback behavior are explicit.
- Keep SSR build compatibility in mind; avoid browser-only globals outside safe lifecycle guards.

## Verification

- Frontend change: `npm run build`.
- Full-stack prop/route change: targeted backend tests plus `npm run build`.

## Review Checklist

- Props/types match backend resources.
- Forms surface validation errors near fields.
- Buttons/actions prevent duplicate submissions.
- Mobile and desktop layouts keep critical workflow text visible.
- SSR build passes.
