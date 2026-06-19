---
name: project-bootstrap
description: Create the initial scaffold for a blank project from an approved architecture plan.
---

# project-bootstrap

## Token Budget

Light to Medium depending on stack. Keep output command-focused.

## When to Use

- After `plan` and `architecture-review` approve stack/scaffold.
- Only for blank/greenfield projects or adding a major new app package.

## Entry Conditions

- Approved architecture plan exists.
- Target directory is safe to modify.
- User requested scaffolding or implementation.

## Procedure

- Confirm approved stack and constraints.
- Create minimal scaffold using official/stable commands.
- Avoid unnecessary dependencies.
- Add baseline README, env example, test/build scripts when appropriate.
- Run verification commands if possible.

## Exit Conditions

- Scaffold exists and basic verification was attempted.
- Next step is `project-discovery` to capture actual repo truth.

## Loop Conditions

- If scaffold command fails, route to `test-debug`.
- If stack assumptions are wrong, route back to `plan`.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. Commands used.
2. Files created.
3. Verification result.
4. Deviations from plan.
5. Next step: `project-discovery`.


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

