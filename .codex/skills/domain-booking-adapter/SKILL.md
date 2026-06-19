---
name: domain-booking-adapter
description: Konekto booking and appointment lifecycle lens for consultations, messages, preparation, outcomes, deliverables, support, reschedule, refund, and audits.
---

# domain-booking-adapter

Status: DRAFT

## When to Use

- Work on appointment creation, cancellation, approval/rejection, payment-gated behavior, session lifecycle, messages, preparation documents, deliverables, outcomes, reviews, support cases, reschedule requests, refund requests, audit events, or related UI.

## Required Context

- `context/product.md`
- `context/domain-rules.md`
- `context/backend-rules.md`
- `context/frontend-rules.md` for UI work
- `context/security.md` for ownership, files, payments, or sensitive data
- `context/testing.md`

## Rules

- Treat `Appointment` as the central workflow entity.
- Appointment statuses currently include: pending_payment, pending_expert, confirmed, in_progress, completed, cancelled, rejected, expired.
- Use existing booking actions and support helpers before adding new lifecycle logic.
- Preserve role boundaries between user, expert, and admin operations.
- Keep payment confirmation/sync as a gate for paid-session behavior.
- Maintain auditability for lifecycle, refund, reschedule, and support decisions.
- Avoid duplicate execution for refund/reschedule/payment callbacks.
- Preserve participant/owner authorization for messages, documents, deliverables, outcomes, and reviews.
- Current product direction is B2C; do not expand company/team/employee booking behavior without human review.

## Verification

- Run targeted tests in `tests/Feature/Booking`.
- Payment-adjacent booking changes should also run relevant `tests/Feature/Payment`.
- UI changes should run `npm run build`.

## Review Checklist

- State transitions are allowed, explicit, and tested.
- Expiration, retry, decline, cancellation, and duplicate-action cases are handled.
- Notifications/realtime payloads remain consistent with the lifecycle event.
- Files and rich text are validated/sanitized and access-controlled.
- User-facing statuses match backend status semantics.
