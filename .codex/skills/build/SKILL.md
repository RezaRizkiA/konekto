---
name: build
description: Implement approved changes with small safe patches and relevant verification.
---

# build

## Token Budget

Medium. Focus on touched files, not full project restatement.

## When to Use

- After an approved plan.
- For implementation, refactor, or scaffold changes.

## Entry Conditions

- Task scope is clear or plan is approved.
- Required context has been read.

## Procedure

- Read relevant files.
- Apply smallest safe change.
- Preserve user changes.
- Follow context and adapter rules.
- Run relevant verification or explain why not.

## Exit Conditions

- Code changes implement the requested scope.
- Verification attempted.
- No unrelated rewrites.

## Loop Conditions

- If tests fail, route to `test-debug`.
- If review finds issues, return to `build`.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. Files changed.
2. What changed.
3. Verification commands and results.
4. Risks remaining.
5. Recommended next skill.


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

