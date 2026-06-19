---
name: ship
description: Execute or plan release shipping with preflight, release candidate, canary/staging, production approval, stable release, and post-release verification.
---

# ship

## Token Budget

Light to Medium.

## When to Use

- After review/security/deploy/rollback gates pass.
- For staging or production release.

## Entry Conditions

- The user request matches this skill.
- Required prior outputs are available or explicitly missing.

## Procedure

- Run preflight checklist.
- Confirm CI status.
- Confirm deployment plan, rollback plan, environment/secrets.
- For production, require human approval.
- Prefer staged release: release candidate → canary/staging → smoke test → stable.
- Record post-release verification.

## Exit Conditions

- Release is shipped or blocked.
- Post-release verification is recorded.

## Loop Conditions

- If smoke test fails, route to `rollback-planner` and `incident-response`.
- If environment protection blocks deploy, route to human approval or `deployment-planner`.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. Release readiness.
2. Preflight result.
3. Deploy steps.
4. Smoke checks.
5. Rollback readiness.
6. Production approval status.
7. Post-release status.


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

