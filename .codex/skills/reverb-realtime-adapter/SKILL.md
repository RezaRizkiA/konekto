---
name: reverb-realtime-adapter
description: Laravel Reverb/Echo realtime lens for Konekto broadcasts, channel authorization, notifications, appointment updates, and message delivery.
---

# reverb-realtime-adapter

Status: DRAFT

## When to Use

- Work on broadcasts, events, channels, Echo/Reverb frontend subscriptions, notifications, appointment realtime payloads, booking messages, or realtime operational issues.

## Required Context

- `context/architecture.md`
- `context/security.md`
- `context/observability.md`
- `context/testing.md`
- Add `context/domain-rules.md` for appointment/message lifecycle events.

## Rules

- Preserve channel authorization in `routes/channels.php` and related support classes.
- Realtime payloads must not expose data to non-participants or wrong roles.
- Use centralized payload helpers such as `AppointmentRealtimePayload` when matching patterns exist.
- Realtime updates should improve workflow awareness without becoming the only source of truth; page refresh/server state should remain authoritative.
- Avoid logging private message content, documents, meeting links, or secrets.

## Verification

- Run realtime-focused tests such as `tests/Feature/RealtimeBroadcastingTest.php`.
- For message/appointment realtime changes, also run targeted booking tests.
- Frontend subscription changes should run `npm run build`.

## Review Checklist

- Channel authorization covers user, expert, admin, and non-participant cases.
- Payload shape matches frontend TypeScript expectations.
- Notifications/messages update UI without duplicate or stale actions.
- Failure/degraded realtime path remains usable.
