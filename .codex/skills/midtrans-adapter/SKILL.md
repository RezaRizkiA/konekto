---
name: midtrans-adapter
description: Midtrans payment lens for Konekto snap tokens, webhook notifications, payment sync, refunds, transaction status, and payment security.
---

# midtrans-adapter

Status: DRAFT

## When to Use

- Work on Midtrans Snap token creation, payment notification callbacks, payment status sync, refund gateway calls, transactions, topups, balance transactions, platform fees, checkout UI, or payment expiry.

## Required Context

- `context/domain-rules.md`
- `context/security.md`
- `context/backend-rules.md`
- `context/testing.md`
- Add `context/observability.md` for webhook reliability, alerts, or production operations.

## Rules

- Do not read, print, commit, or store real Midtrans credentials.
- Requires Security Review for webhook validation/signature, refund, payout, or bank account changes.
- Keep webhook payload compatibility and signature/security expectations intact.
- Payment callbacks and sync operations must be idempotent or protected from duplicate side effects.
- Payment success/failure must update appointment and transaction state consistently.
- Refund approval, gateway retry, and decline must preserve auditability.
- User-facing payment expiry and failure states must remain clear.

## Verification

- Run targeted payment feature tests, especially `tests/Feature/Payment/MidtransPaymentTest.php`.
- Run booking lifecycle tests when payment state affects appointment behavior.
- Frontend checkout/payment UI changes should run `npm run build`.

## Review Checklist

- No secrets are exposed in logs, context, tests, or errors.
- Duplicate webhook/retry behavior does not double-credit, double-refund, or double-transition.
- Appointment and transaction statuses remain consistent.
- Failure paths are recoverable and visible to user/admin.
- Production changes have rollback and reconciliation notes.
