---
name: context-generator
description: Generate draft project context files from discovery results and approved decisions.
---

# context-generator

## Token Budget

Medium. Target 3K–8K tokens; chunk large context by file.

## When to Use

- After `project-discovery`.
- After major approved architecture/product decisions for blank projects.

## Entry Conditions

- The user request matches this skill.
- Required prior outputs are available or explicitly missing.

## Procedure

- Use discovery and approved decisions as source.
- Create or draft context files with `Status: DRAFT`.
- Separate product, architecture, backend, frontend, domain, testing, delivery, security, observability, operations.
- Do not mark context as APPROVED.

## Exit Conditions

- Draft context is specific, compact, and marked DRAFT.
- Human review items are explicit.

## Loop Conditions

- If discovery is incomplete, route back to `project-discovery`.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. Draft context files or patch plan.
2. Assumptions.
3. Human review checklist.
4. Suggested status changes.
5. Next step: `adapter-generator` or human review.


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

