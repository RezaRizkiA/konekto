---
name: ci-setup
description: Create or review CI workflows for build, test, lint, typecheck, security, caching, artifacts, and permissions.
---

# ci-setup

## Token Budget

Light to Medium.

## When to Use

- New project needing CI.
- Existing project missing checks.
- Release readiness.

## Entry Conditions

- The user request matches this skill.
- Required prior outputs are available or explicitly missing.

## Procedure

- Detect stack and commands from context/discovery.
- Propose minimal CI pipeline.
- Use least privileges.
- Separate CI from deploy where appropriate.
- Avoid exposing secrets to untrusted contexts.

## Exit Conditions

- CI checks are defined or gaps are explicit.

## Loop Conditions

- If commands are unknown, route to `project-discovery` or `testing.md` update.
- If CI fails, route to `test-debug`.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. CI workflow plan or changes.
2. Commands covered.
3. Permissions/secrets notes.
4. Required branch protection/checks.
5. Verification strategy.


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

