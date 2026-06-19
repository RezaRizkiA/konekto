---
name: devils-advocate
description: Stress-test a spec or plan by assuming it is wrong and looking for failure modes.
---

# devils-advocate

## Token Budget

Medium to Heavy. Use only when risk warrants it.

## When to Use

- High-risk features: auth, payments, data model, permissions, privacy, lifecycle, production, multi-role workflows.
- When a plan seems too optimistic.

## Entry Conditions

- The user request matches this skill.
- Required prior outputs are available or explicitly missing.

## Procedure

- Enumerate failure modes, abuse cases, operational edge cases, race conditions, lifecycle conflicts, hidden costs, migration risks, and security risks.
- Do not implement.
- Recommend mitigations and scope cuts.

## Exit Conditions

- Risks are explicit and either accepted, mitigated, or escalated.

## Loop Conditions

- If risks change requirements, route to `spec`.
- If risks change architecture, route to `plan` or `architecture-review`.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. Top failure modes.
2. Likelihood/impact.
3. Mitigations.
4. Scope cuts.
5. Required gates before build.
6. Whether to return to `spec`, `plan`, or `architecture-review`.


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

