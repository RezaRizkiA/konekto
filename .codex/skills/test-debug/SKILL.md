---
name: test-debug
description: Investigate failing tests, build errors, runtime bugs, regressions, or unclear technical failures.
---

# test-debug

## Token Budget

Medium. Include root cause evidence, not guesswork.

## When to Use

- Failing test/build/lint/typecheck.
- Bug reproduction.
- Post-build verification failure.

## Entry Conditions

- The user request matches this skill.
- Required prior outputs are available or explicitly missing.

## Procedure

- Capture exact error.
- Identify reproduction path.
- Inspect relevant files.
- Form hypotheses and test them.
- Propose or apply minimal fix if requested.

## Exit Conditions

- Root cause is identified or blocker is explicit.
- Fix path is clear or escalated.

## Loop Conditions

- If fix is needed, route to `build`.
- If root cause is architecture mismatch, route to `architecture-review`.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. Failure summary.
2. Root cause or strongest hypothesis.
3. Evidence.
4. Fix plan or patch.
5. Verification result.
6. Next loop target.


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

