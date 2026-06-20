# Agent Workflow Bootstrap v3

This file is the repository entrypoint for AI coding agents.

It must work in three cases:

1. Existing project with approved `context/` and project-specific adapters.
2. Existing project without reliable `context/` or adapters.
3. Blank/greenfield project with no app scaffold yet.

## Core Rules

- Read before editing.
- Prefer the smallest safe change.
- Do not rewrite unrelated files.
- Do not invent project rules when the repository can be inspected.
- Do not treat generated context, adapters, or shared state as final until reviewed by a human.
- For risky changes, plan first and wait for approval before implementation.
- Preserve user changes. Do not revert or delete unrelated work without explicit approval.
- Verify with relevant tests, build, lint, typecheck, migration, or smoke commands when possible.
- If no files were edited, say so explicitly.

## Context Status

`context/README.md` may exist even when the project has no approved context yet.
Always check its status.

Supported statuses:

- `Status: TEMPLATE` — starter files only. Not a source of truth.
- `Status: DRAFT` — generated or partially edited context. Not final until reviewed.
- `Status: APPROVED` — reviewed project context. Can be used as source of truth.

`context/README.md` is the package-level approval gate for all files under `context/`.

If `context/README.md` is `Status: TEMPLATE` or `Status: DRAFT`, the entire context package is not approved. In that state, child context files may be read only as draft/reference material, not as final source of truth, even if a child file says `Status: APPROVED`.

Child file statuses are local review progress markers. They do not override the package-level status in `context/README.md`.

Only when `context/README.md` is `Status: APPROVED` may relevant child context files be treated as approved project source of truth.

## Context Routing

### If `context/README.md` exists and status is `APPROVED`

Read `context/README.md` first.
Then read only the context files relevant to the task.
Avoid loading all context files by default.

### If this is an existing project but context is missing, `TEMPLATE`, or `DRAFT`

Do not guess the project architecture.
Use this setup flow first:

```text
→ workflow-router
→ project-discovery
→ context-generator
→ adapter-generator
→ context-review
→ human review
→ mark context as APPROVED
→ normal lifecycle workflow
```

Use this when the repository already has inspectable files such as source code, package manifests, routes, tests, framework config, migrations, CI config, or build scripts.

### If the task is a meta/workflow review

Do not force full application discovery only because `context/README.md` is missing, `TEMPLATE`, or `DRAFT`.

Use targeted read-only inspection first when the user asks to review or improve agent workflow, `AGENTS.md`, `.codex/skills/`, workflow routing, context approval flow, shared-state conventions, or other AI-agent process files.

```text
→ workflow-router
→ review or architecture-review
→ read only relevant workflow, context, and skill files
→ report findings
```

Run the full `project-discovery → context-generator → adapter-generator → context-review` flow only when the task requires validating application architecture or regenerating project context.

### If this is a blank/greenfield project with no app scaffold yet

Do not run `project-discovery` as the first real work step. There is no project structure to discover.
Use this flow first:

```text
→ workflow-router
→ spec
→ spec-review
→ devils-advocate if risky or unclear
→ plan
→ architecture-review
→ context-updater if durable decisions were approved
→ project-bootstrap
→ project-discovery
→ context-generator
→ adapter-generator
→ context-review
→ human review
→ mark context as APPROVED
→ normal lifecycle workflow
```

Use this when the project has no meaningful source code, framework setup, package manifest, or architecture yet.

## Router Decision Matrix

Use `workflow-router` to choose the smallest safe path.

| Signal | Route |
|---|---|
| No scaffold, no package manifest, no framework config | blank project → `spec` first |
| Existing codebase, missing/unapproved context | `project-discovery → context-generator → adapter-generator → context-review → human review` |
| Meta/workflow review of `AGENTS.md`, `.codex/skills/`, context approval, or agent process | targeted workflow review; do not force full app discovery |
| Approved context exists | read relevant context, then lifecycle skill |
| Mentions prototype, spike, demo, or throwaway | use lighter gates; avoid production-heavy flow |
| Mentions production, real users, deploy, security, payments, auth, privacy, compliance | add `security-review`, `deployment-planner`, `rollback-planner`, `observability`, and HITL gates |
| Touches architecture, data model, permissions, payment, lifecycle, multi-role workflow | add `devils-advocate` and `architecture-review` |
| Bug, failing test, runtime error | `test-debug → build → review` |
| Dependency upgrade | `dependency-upgrade → test-debug → review → ship if needed` |
| UI/visual consistency task | add `design-taste` as a lens |
| Release/deploy task | `git-workflow → ci-setup/deployment-planner → rollback-planner → security-review → ship` |
| Production incident | `incident-response → rollback/mitigation → postmortem → context-updater` |

## Available Foundation Skills

Do not treat this list as a fixed sequence. These are tools selected by the router.

### Orchestration & State

- `workflow-router`
- `shared-state`
- `context-updater`

### Discovery & Knowledge

- `project-discovery`
- `context-generator`
- `adapter-generator`
- `context-review`

### Definition & Design

- `spec`
- `spec-review`
- `devils-advocate`
- `plan`
- `architecture-review`
- `design-taste`

### Build & Verify

- `project-bootstrap`
- `build`
- `test-debug`
- `review`
- `security-review`

### Delivery

- `git-workflow`
- `ci-setup`
- `deployment-planner`
- `rollback-planner`
- `ship`

### Operations

- `observability`
- `maintenance`
- `dependency-upgrade`
- `incident-response`
- `postmortem`

## Adapter Skills

Use adapter skills as lenses, not phases.

Examples:

- `laravel-adapter`
- `nextjs-adapter`
- `vue-inertia-adapter`
- `stripe-adapter`
- `domain-booking-adapter`
- `design-system-adapter`

Adapters should be generated by `adapter-generator`, reviewed by `context-review` and then by the user, stored in `.codex/skills/<adapter-name>/SKILL.md`, and indexed in `context/adapter-routing.md`.

## Shared State

Use `.agent/state.json` and `.agent/handoff.md` only as working memory between agent steps.

Shared state is useful for token efficiency, but it is not the source of truth.
Approved durable decisions belong in `context/` through `context-updater`.

Use shared state to store:

- current workflow branch
- approved decisions
- pending questions
- current phase
- next recommended skill
- verification commands already run
- known risks and blockers

Do not store secrets, credentials, tokens, private keys, or sensitive production data.

## Loop Rules

Workflows are not linear. Every phase must report whether it is done, blocked, or needs a loop.

Common loops:

```text
build → review → if review fails: build
build → test-debug → if tests fail: build
plan → architecture-review → if architecture risk is found: plan
project-bootstrap → project-discovery → if scaffold mismatch is found: project-bootstrap or plan
deployment-planner → rollback-planner → if rollback is unsafe: deployment-planner or architecture-review
ship → if smoke test fails: rollback-planner → incident-response
incident-response → postmortem → context-updater
```

Escalate to human when:

- data loss is possible
- payment, auth, permissions, privacy, security, or production deploy risk appears
- requirements conflict
- the agent cannot verify safely
- rollback strategy is missing for a production change

## Token Budget

Use the smallest output that preserves correctness.

| Tier | Skills | Output Target |
|---|---|---|
| Tiny | `workflow-router`, `shared-state`, `git-workflow`, `context-updater` | under 1.5K tokens |
| Light | `ci-setup`, `ship`, simple `project-bootstrap`, adapter routing updates | 1.5K–3K tokens |
| Medium | `plan`, `build`, `review`, `test-debug`, `deployment-planner`, `rollback-planner` | 3K–8K tokens |
| Heavy | `spec`, `spec-review`, `architecture-review`, `security-review`, `incident-response`, `postmortem` | chunk if needed |

Heavy skills must summarize findings and avoid dumping entire files.
Review should focus on diffs and touched files.
Build should not restate full specs unless needed.

## Human-in-the-Loop Gates

Minimum human approval gates:

1. After `spec-review` or `architecture-review` for major requirements or architecture decisions.
2. After `git-workflow` when a PR is ready for review or before merge.
3. Before `ship` to production.
4. After `postmortem` before durable process/context changes are finalized.

## Gate Selection

Meta/workflow review:

```text
workflow-router → review/architecture-review → targeted file inspection → findings
```

Small copy/UI task:

```text
workflow-router → plan → build → review
```

Bug/error:

```text
workflow-router → test-debug → build → review
```

New feature after project is ready:

```text
workflow-router → spec → spec-review → plan → build → review → git-workflow → context-updater if durable knowledge changed
```

High-risk feature:

```text
workflow-router → spec → spec-review → devils-advocate → plan → architecture-review → build → test-debug → review → security-review → git-workflow → context-updater
```

Blank project MVP:

```text
workflow-router → spec → spec-review → plan → architecture-review → project-bootstrap → project-discovery → context-generator → adapter-generator → context-review → human review
```

Blank project production-ready:

```text
workflow-router → spec → spec-review → devils-advocate → plan → architecture-review → context-updater → project-bootstrap → project-discovery → context-generator → adapter-generator → context-review → human review → build → review → git-workflow → ci-setup → deployment-planner → rollback-planner → security-review → ship → observability → maintenance
```

Existing repository with missing context:

```text
workflow-router → project-discovery → context-generator → adapter-generator → context-review → human review
```

Production release:

```text
workflow-router → review → security-review → git-workflow → ci-setup → deployment-planner → rollback-planner → ship → observability
```

Production incident:

```text
workflow-router → incident-response → rollback-planner if needed → postmortem → context-updater
```

## Output Standard

For every task, report:

- What was inspected.
- What was changed, if anything.
- What assumptions were made.
- What verification was run.
- What loop, blocker, or escalation remains.
- What shared state or context was updated, if any.

If no files were edited, say so explicitly.
