---
name: plan
description: Create an implementation or architecture plan with files, phases, risks, verification, and rollback considerations.
---

# plan

## Token Budget

Medium. Target 3K–8K tokens.

## When to Use

- After approved spec.
- Before risky implementation.
- Before project bootstrap.

## Entry Conditions

- The user request matches this skill.
- Required prior outputs are available or explicitly missing.

## Procedure

- Read relevant context only.
- Identify files/areas, data contracts, dependencies, risks, tests, and sequencing.
- For blank projects, plan stack and scaffold before coding.
- Avoid over-engineering; separate MVP from later work.

## Exit Conditions

- Plan is actionable and bounded.
- Human approval needed is clear.

## Loop Conditions

- If architecture uncertainty exists, route to `architecture-review`.
- If requirements are missing, route back to `spec`.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. Recommended approach.
2. Files/areas affected.
3. Data/API contracts.
4. Step-by-step implementation plan.
5. Verification plan.
6. Risks and rollback notes.
7. Readiness for `architecture-review` or `build`.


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

