---
name: dependency-upgrade
description: Plan and execute safe dependency upgrades with compatibility checks, lockfile rules, tests, and rollback.
---

# dependency-upgrade

## Token Budget

Medium.

## When to Use

- Package upgrades.
- Security patches.
- Framework or toolchain upgrades.

## Entry Conditions

- The user request matches this skill.
- Required prior outputs are available or explicitly missing.

## Procedure

- Inspect package manifests and lockfiles.
- Identify current and target versions.
- Read changelogs/release notes when needed.
- Upgrade in small batches.
- Run tests/build.
- Prepare rollback.

## Exit Conditions

- Upgrade is verified or blocked with reasons.

## Loop Conditions

- If tests fail, route to `test-debug`.
- If architecture changes needed, route to `architecture-review`.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. Upgrade scope.
2. Version changes.
3. Compatibility risks.
4. Commands run.
5. Test/build result.
6. Rollback notes.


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

