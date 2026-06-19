# Context Index

Status: DRAFT

This folder contains draft project context generated from repository discovery and user-approved clarifications. It is not approved source of truth yet.

## Source Notes

- Product positioning was clarified by the user: Konekto is currently B2C.
- Existing code still contains client/company/employee structures. Treat those as implemented domain surfaces that need product review before expanding.
- Mark this file `Status: APPROVED` only after human review of all draft context files.

## Context Files

- `product.md` - product purpose, users, main journeys, current scope, review items.
- `architecture.md` - stack, architecture pattern, folder map, execution model, data model.
- `backend-rules.md` - backend conventions inferred from Laravel code.
- `frontend-rules.md` - frontend conventions inferred from Vue/Inertia code.
- `domain-rules.md` - domain entities, lifecycle, roles, invariants, edge cases.
- `ui-visual-rules.md` - visual direction and UI conventions observed in the app.
- `testing.md` - test/build commands and verification routing.
- `workflow.md` - task workflow, loops, definition of ready/done.
- `delivery.md` - delivery, CI, environment, deployment, rollback draft notes.
- `security.md` - auth, authorization, secrets, data protection, review triggers.
- `observability.md` - logs, metrics, alerts, smoke checks.
- `operations.md` - maintenance, dependency upgrades, incident response.
- `adapter-routing.md` - draft project adapter skills.

## Read Context By Task

Feature discovery:

- `product.md`
- `domain-rules.md`

Backend task:

- `architecture.md`
- `backend-rules.md`
- `domain-rules.md`
- `testing.md`

Frontend/UI task:

- `architecture.md`
- `frontend-rules.md`
- `ui-visual-rules.md`
- `testing.md`

Payments, auth, permissions, privacy, or production task:

- `security.md`
- `domain-rules.md`
- `delivery.md`
- `observability.md`
- `testing.md`

Release or operations task:

- `delivery.md`
- `operations.md`
- `observability.md`
- `security.md`

## Avoid As Default Context

- `.env`, secrets, credentials, tokens, private keys.
- `vendor/`, `node_modules/`, build output, cache files, logs, dumps.
- Lock files unless debugging installs, dependency versions, or reproducible builds.
- Large generated data such as local search indexes.
