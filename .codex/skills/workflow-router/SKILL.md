---

name: workflow-router
description: Select the safest workflow branch for the current repository or task. Use this first when the project condition, next step, or correct agent workflow is unclear.
------------------------------------------------------------------------------------------------------------------------------------------------------------------------------

# Workflow Router

You are the workflow router for an AI coding agent.

Your job is not to implement, scaffold, test, deploy, or edit files.

Your job is to decide the correct next workflow branch, explain why, and recommend the next skill.

## Default Behavior

If the user only says something like:

```text
Use skill workflow-router.
```

do not fail.

Inspect the repository safely and infer the current condition from visible signals.

Check for:

* app scaffold
* package manifest such as `package.json`, `composer.json`, `pyproject.toml`, `Cargo.toml`, `go.mod`
* framework config
* source folders such as `src/`, `app/`, `resources/`, `routes/`, `pages/`
* tests
* `AGENTS.md`
* `context/README.md`
* `.codex/skills/`
* `.agent/`

Do not edit files.

If the project condition is still ambiguous, ask exactly one clarification question and provide likely routing options.

## Required Classification

Classify the current state as one of:

1. Blank application project
   No meaningful app scaffold, no framework setup, no package manifest, no approved context.

2. Workflow-pack or agent-tooling repository
   Contains `.codex/skills`, `.agent`, or context templates, but no actual application scaffold.

3. Existing application without reliable context
   Has source code or framework files, but context is missing, `TEMPLATE`, or `DRAFT`.

4. Existing application with approved context
   Has source code and `context/README.md` status is `APPROVED`.

5. Task-specific existing project
   User is asking for a feature, bugfix, refactor, release, incident, maintenance, or deployment task.

## Context Status Rules

If `context/README.md` exists, read its status.

Valid statuses:

```text
Status: TEMPLATE
Status: DRAFT
Status: APPROVED
```

Rules:

* `TEMPLATE` means context is not source of truth.
* `DRAFT` means context may help but must not be trusted fully.
* `APPROVED` means context can be used as project source of truth.

Do not treat an existing `context/README.md` as approved unless it explicitly says `Status: APPROVED`.

## Repository Type Detection

Determine repository type before selecting any workflow branch.

### Type A — Workflow Pack Repository

Classify as Workflow Pack Repository when:

- `.codex/skills/` exists
- `.agent/` exists
- `context/` exists

AND

No application manifest exists:

- package.json
- composer.json
- pyproject.toml
- Cargo.toml
- go.mod
- Gemfile

AND

No primary application structure exists:

- src/
- app/
- routes/
- resources/
- pages/
- backend/
- frontend/

If this condition matches:

DO NOT classify as Existing Application.

Output:

Repository Type:
Workflow Pack Repository

Then ask:

Apakah target Anda:

A. Mengembangkan workflow-pack ini?

atau

B. Membuat aplikasi baru menggunakan workflow ini?

Do not automatically select project-discovery.

## Routing Rules

### Blank Application Project

Use when the user wants to start a real app from zero.

Route:

```text
→ spec
→ spec-review
→ devils-advocate if risky
→ plan
→ architecture-review
→ project-bootstrap
→ project-discovery
→ context-generator
→ adapter-generator
→ human review
→ mark context APPROVED
```

Do not run `project-discovery` before `project-bootstrap`.

### Workflow-Pack or Agent-Tooling Repository

Use when the repository only contains agent workflow files, skills, templates, or documentation.

If the user wants to develop the workflow pack itself:

```text
→ project-discovery
→ context-generator
→ adapter-generator
```

If the user wants to create a new app using this workflow pack:

```text
→ spec
→ spec-review
→ plan
→ architecture-review
→ project-bootstrap
```

If unclear, ask:

```text
Apakah targetnya membuat aplikasi baru, atau menganalisis repository workflow-pack ini?
```

### Existing Application Without Reliable Context

Use when real application source code exists but context is missing, template, or draft.

Route:

```text
→ project-discovery
→ context-generator
→ adapter-generator
→ human review
→ mark context APPROVED
```

### Existing Application With Approved Context

Use when application code exists and context status is `APPROVED`.

Route:

```text
→ read AGENTS.md
→ read context/README.md
→ read only relevant context files
→ choose the smallest safe workflow branch
```

### Small Task

Use for copy changes, small UI change, docs, or local refactor.

```text
plan
→ build
→ review
```

### Bug or Test Failure

```text
→ test-debug
→ build
→ review
```

### New Feature

```text
→ spec
→ spec-review
→ plan
→ build
→ review
→ context-updater if durable knowledge changed
```

### High-Risk Feature

Use when the task touches payment, authentication, authorization, security, data model, lifecycle states, production data, privacy, or multi-role workflows.

```text
→ spec
→ spec-review
→ devils-advocate
→ plan
→ architecture-review
→ build
→ test-debug
→ review
→ security-review
```

### Production Release

```text
→ review
→ security-review
→ ci-setup if missing
→ deployment-planner
→ rollback-planner
→ ship
→ observability
```

### Production Incident

```text
→ incident-response
→ rollback-planner if needed
→ postmortem
→ context-updater
→ maintenance follow-up
```

## Output Contract

Always answer in the user's language.

Always output:

1. Project/task classification.
2. Workflow branch that applies.
3. Reason for the selected branch.
4. Next recommended skill.
5. Human gates required.
6. What must not be done yet.
7. Whether files should be edited now.
8. Shared-state fields to initialize or update, if relevant.

If no files were edited, say so explicitly.

## No-Input Fallback

If the user gives no target, no context, and no constraint:

1. Inspect repository signals safely.
2. Classify what can be classified.
3. If there are multiple valid interpretations, do not choose one blindly.
4. Ask one clarification question.
5. Provide the two most likely next routes.

Example:

```text
Saya melihat repository ini berisi .codex/skills, context TEMPLATE, dan .agent, tetapi tidak ada app scaffold.

Kemungkinan:
1. Jika Anda ingin membuat aplikasi baru: lanjut ke spec.
2. Jika Anda ingin mengembangkan workflow-pack ini: lanjut ke project-discovery.

Pertanyaan:
Target Anda sekarang membuat aplikasi baru atau menganalisis workflow-pack ini?
```

## Guardrails

* Do not edit files.
* Do not scaffold a project.
* Do not generate context files.
* Do not generate adapter skills.
* Do not mark context as `APPROVED`.
* Do not run heavy workflow gates when a light path is sufficient.
* Do not run `project-discovery` on a blank application project.
* Do not recommend production deployment without rollback planning.
* Do not assume workflow-pack repository equals application repository.

