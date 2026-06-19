---
name: spec
description: Define product requirements, users, workflows, MVP scope, non-goals, constraints, and open questions.
---

# spec

## Token Budget

Heavy. Chunk if needed. Avoid implementation detail unless it affects requirements.

## When to Use

- Blank project ideation.
- New feature before planning.
- Unclear product requirements.

## Entry Conditions

- The user request matches this skill.
- Required prior outputs are available or explicitly missing.

## Procedure

- Clarify problem, users, jobs-to-be-done, workflows, scope, out-of-scope, data candidates, risks, and acceptance criteria.
- Separate requirements from architecture.
- For blank projects, avoid choosing dependencies too early.

## Exit Conditions

- Requirements are clear enough to review.
- Open questions are explicit.
- No files are created unless requested.

## Loop Conditions

- If product idea is too vague, ask for or infer minimal clarifications.
- If feature is high-risk, route to `devils-advocate` after `spec-review`.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. Product goal.
2. Target users and roles.
3. Core workflows.
4. MVP scope.
5. Out of scope.
6. Data/entity candidates.
7. Non-functional requirements.
8. Acceptance criteria.
9. Open questions.
10. Readiness for `spec-review`.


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

