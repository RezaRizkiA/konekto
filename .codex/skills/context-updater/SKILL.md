---
name: context-updater
description: Update approved context when durable decisions, rules, architecture, delivery, security, operations, or incident lessons change.
---

# context-updater

## Token Budget

Tiny to Light. Keep updates surgical.

## When to Use

- After approved durable decisions.
- After architecture-review, deployment-planner, rollback-planner, postmortem, or major feature decisions.
- When context is stale.

## Entry Conditions

- The user request matches this skill.
- Required prior outputs are available or explicitly missing.

## Procedure

- Identify durable knowledge.
- Choose exact context file.
- Patch only relevant sections.
- Do not add chat history or temporary implementation detail.
- Keep status rules intact.

## Exit Conditions

- Context reflects durable project truth without bloat.

## Loop Conditions

- If change is temporary, update `.agent/` instead.
- If human approval is missing, keep status DRAFT.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. Context file(s) to update.
2. Proposed patch or summary.
3. Reason.
4. Whether human approval is required.
5. New status if applicable.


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

