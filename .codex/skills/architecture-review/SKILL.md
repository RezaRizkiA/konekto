---
name: architecture-review
description: Review architecture decisions for fit, simplicity, scalability, migration risk, integration risk, and over-engineering.
---

# architecture-review

## Token Budget

Heavy. Chunk by subsystem if needed.

## When to Use

- Before project bootstrap.
- Before large refactor or architecture change.
- When deployment, data, security, or lifecycle constraints are significant.

## Entry Conditions

- The user request matches this skill.
- Required prior outputs are available or explicitly missing.

## Procedure

- Review stack choice, module boundaries, data model direction, integration points, testing strategy, deployment fit, rollback feasibility.
- Identify over-engineering and under-engineering.
- Recommend approve/revise/block.

## Exit Conditions

- Architecture is approved, revised, or blocked with reasons.

## Loop Conditions

- If blocked, route back to `plan`.
- If durable decisions are approved, route to `context-updater`.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. Architecture fit.
2. Over-engineering risk.
3. Under-engineering risk.
4. Missing decisions.
5. Migration/deploy/security risks.
6. Recommendation.
7. Context updates needed.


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

