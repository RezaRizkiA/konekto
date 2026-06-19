# Adapter Routing

Status: APPROVED

Project-specific adapter skills have been drafted by `adapter-generator` in `.codex/skills/<adapter-name>/SKILL.md`. They still need human review before being treated as approved project rules.

## Draft Adapter Index

| Adapter Skill | Use When | Required Context |
|---|---|---|
| `laravel-adapter` | Backend routes, controllers, actions, models, migrations, queues, policies, tests | `architecture.md`, `backend-rules.md`, `testing.md` |
| `vue-inertia-adapter` | Inertia pages, Vue components, Ziggy routes, SSR build, TypeScript props | `architecture.md`, `frontend-rules.md`, `ui-visual-rules.md`, `testing.md` |
| `tailwind-ui-adapter` | Styling, responsive layout, UI component consistency | `frontend-rules.md`, `ui-visual-rules.md` |
| `spatie-permission-adapter` | Roles, permissions, middleware, policies | `backend-rules.md`, `domain-rules.md`, `security.md` |
| `domain-booking-adapter` | Appointment lifecycle, booking, messages, preparation, outcomes, support, reschedule/refund | `product.md`, `domain-rules.md`, `backend-rules.md`, `testing.md` |
| `midtrans-adapter` | Snap token, webhook notification, payment sync, refund flows | `domain-rules.md`, `security.md`, `testing.md` |
| `meilisearch-adapter` | Expert search/filtering, Scout indexing, local search service | `architecture.md`, `testing.md`, `observability.md` |
| `reverb-realtime-adapter` | Broadcast channels, Echo/Reverb updates, notifications/messages | `architecture.md`, `security.md`, `observability.md` |

## Review Checklist

- Confirm each adapter reflects the current B2C product direction.
- Confirm legacy or future B2B/company/team/employee surfaces before using adapters to expand them.
- Confirm payment, refund, payout, and realtime production rules before marking adapters approved.
- Confirm adapter names and routing are useful for day-to-day work.

## Rules

- Adapters are lenses, not lifecycle phases.
- Do not treat draft adapters as approved until reviewed by a human.
- Do not create a root `adapters/` folder unless a separate non-Codex tool requires it.
