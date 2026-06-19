---
name: project-discovery
description: Inspect an existing repository to infer stack, architecture, workflows, tests, risks, and candidate context/adapters.
---

# project-discovery

## Token Budget

Medium. Target 3K–8K tokens. Do not dump entire tree unless requested.

## When to Use

- Existing project with missing, template, draft, stale, or unreliable context.
- After `project-bootstrap` creates an initial scaffold.

## Entry Conditions

- Repository has inspectable files such as source code, manifests, framework config, tests, or docs.
- If repo is blank, route back to `spec`/`project-bootstrap`.

## Procedure

- Inspect package manifests, framework config, source directories, routes, tests, migrations/schema, CI config, and docs.
- Identify generated/noisy directories to avoid.
- Infer stack and architecture from files, not guesses.
- Note mismatches between docs and code.

## Exit Conditions

- Output answers the requested scope.
- Next step is clearly stated.
- No unnecessary files were edited.

## Loop Conditions

- If discovery finds no scaffold, route to blank project flow.
- If core stack is unclear, inspect more files or ask for clarification.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. Product summary.
2. Tech stack.
3. Architecture pattern.
4. Key domains/workflows.
5. Test/build commands.
6. Noisy/generated folders to avoid.
7. Suggested context files.
8. Suggested adapter skills.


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

