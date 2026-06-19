---
name: shared-state
description: Maintain compact temporary handoff state in `.agent/state.json` and `.agent/handoff.md` without treating it as source of truth.
---

# shared-state

## Token Budget

Tiny. Target under 1.5K tokens.

## When to Use

- Between granular skill steps.
- When previous outputs are long and the next step needs compact state.
- When an agent run needs a machine-readable handoff.

## Entry Conditions

- The user request matches this skill.
- Required prior outputs are available or explicitly missing.

## Procedure

- Read existing `.agent/state.json` if present.
- Update only compact fields: project mode, current phase, approved decisions, open questions, verification, risks, next skill.
- Keep durable decisions out of shared state unless mirrored from approved context.
- Never include secrets.

## Exit Conditions

- `.agent/state.json` or handoff summary is compact, current, and secret-free.

## Loop Conditions

- If a durable decision was made, route to `context-updater` after human approval.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. Updated state summary.
2. Fields changed.
3. Next recommended skill.
4. Whether durable context update is required.


## Universal Contract

For every run, report:

- What was inspected.
- What changed, if anything.
- What assumptions were made.
- What verification was run.
- What loop, blocker, or escalation remains.
- Whether `.agent/` shared state or `context/` should be updated.

Do not edit files unless the user explicitly requested implementation or this skill's task requires file creation.
Do not store secrets in shared state or context.

