---
name: spec-review
description: Review a spec for gaps, assumptions, risks, scope creep, missing acceptance criteria, and readiness for planning.
---

# spec-review

## Token Budget

Heavy. Chunk if spec is long.

## When to Use

- After `spec` and before `plan`.
- Before architecture planning for high-impact features or blank projects.

## Entry Conditions

- The user request matches this skill.
- Required prior outputs are available or explicitly missing.

## Procedure

- Challenge assumptions.
- Identify missing requirements, unclear roles, edge cases, lifecycle gaps, data ownership issues, and over/under-scoping.
- Recommend revisions before planning.

## Exit Conditions

- Spec is either ready for plan or blocked with explicit gaps.

## Loop Conditions

- If gaps are critical, route back to `spec`.
- If risky but mostly clear, route to `devils-advocate`.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. Critical gaps.
2. Hidden assumptions.
3. Missing product decisions.
4. Scope risks.
5. Revised spec recommendation.
6. Readiness for `plan` or `devils-advocate`.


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

