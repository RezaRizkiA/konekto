---
name: review
description: Review recent changes or a proposed diff for correctness, risk, tests, maintainability, and scope control.
---

# review

## Token Budget

Medium. Focus on diffs/touched files.

## When to Use

- After `build`.
- Before PR/merge.
- For code review or self-review.

## Entry Conditions

- The user request matches this skill.
- Required prior outputs are available or explicitly missing.

## Procedure

- Inspect changed files and relevant context.
- Prioritize findings by severity.
- Check tests, auth, data, edge cases, regressions, style, and scope creep.
- Avoid nitpicks unless they affect correctness or maintainability.

## Exit Conditions

- Changes are approved, need revision, or blocked with reasons.

## Loop Conditions

- If review fails, route to `build`.
- If security risk found, route to `security-review`.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. Findings by severity.
2. Missing tests.
3. Risk assessment.
4. Approve/revise/block recommendation.
5. Next skill: `build`, `security-review`, or `git-workflow`.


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

