---
name: rollback-planner
description: Plan rollback and recovery for production changes, including app version, database, feature flags, backups, and verification.
---

# rollback-planner

## Token Budget

Medium.

## When to Use

- Before production release.
- When deployment includes migrations, config changes, external services, or risky rollout.
- During incident mitigation.

## Entry Conditions

- The user request matches this skill.
- Required prior outputs are available or explicitly missing.

## Procedure

- Identify rollback triggers.
- Define app rollback, database rollback or forward-fix, backup/restore, feature flags, data repair, smoke checks.
- Prefer executable commands/scripts when possible.
- Escalate if rollback is unsafe or impossible.

## Exit Conditions

- Rollback plan is executable or unsafe rollback is explicitly escalated.

## Loop Conditions

- If rollback cannot be made safe, route to `deployment-planner`, `architecture-review`, or human gate.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. Rollback triggers.
2. Rollback commands/steps.
3. Database strategy.
4. Backup/restore requirements.
5. Feature flag/canary plan if relevant.
6. Verification after rollback.
7. Human approval needed.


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

