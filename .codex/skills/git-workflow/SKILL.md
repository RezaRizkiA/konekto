---
name: git-workflow
description: Prepare Git/PR workflow: branch, commits, PR summary, review checklist, and merge readiness.
---

# git-workflow

## Token Budget

Tiny. Target under 1.5K tokens unless diff is large.

## When to Use

- After review passes.
- When user asks for commit, branch, PR, merge, rebase, or conflict guidance.

## Entry Conditions

- The user request matches this skill.
- Required prior outputs are available or explicitly missing.

## Procedure

- Inspect changed files/status if available.
- Group changes into logical commits.
- Draft commit messages and PR summary.
- Identify required reviewers and checks.
- Do not merge or push unless explicitly requested and permitted.

## Exit Conditions

- PR/commit plan is clear.
- Human PR review gate is noted.

## Loop Conditions

- If diff contains unrelated changes, route back to `build` or ask user how to split.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. Branch/commit recommendation.
2. PR title/summary.
3. Review checklist.
4. Required checks.
5. Merge readiness.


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

