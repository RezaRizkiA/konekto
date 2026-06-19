---
name: maintenance
description: Plan recurring maintenance: dependency updates, backups, cleanup, audits, performance review, context review, and operational checks.
---

# maintenance

## Token Budget

Medium.

## When to Use

- After ship.
- On a recurring maintenance cycle.
- When project context or dependencies are stale.

## Entry Conditions

- The user request matches this skill.
- Required prior outputs are available or explicitly missing.

## Procedure

- Check dependencies, security advisories, backups, logs, performance, CI health, docs/context freshness, flaky tests, deprecations.
- Prioritize low-risk maintenance first.

## Exit Conditions

- Maintenance actions are prioritized and bounded.

## Loop Conditions

- Dependency work routes to `dependency-upgrade`.
- Bugs route to `test-debug`.
- Durable rules route to `context-updater`.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. Maintenance checklist.
2. Findings.
3. Priority actions.
4. Required skills next.
5. Verification plan.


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

