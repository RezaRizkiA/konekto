---
name: adapter-generator
description: Propose or create project-specific adapter skills from approved or draft context.
---

# adapter-generator

## Token Budget

Medium. Target 3K–8K tokens; one adapter per chunk when needed.

## When to Use

- After `context-generator`.
- When a project adopts a new framework, payment provider, UI system, domain workflow, or deploy target.

## Entry Conditions

- The user request matches this skill.
- Required prior outputs are available or explicitly missing.

## Procedure

- Identify stack/domain lenses needed.
- Draft `.codex/skills/<adapter-name>/SKILL.md`.
- Update or draft `context/adapter-routing.md`.
- Keep adapters as lenses, not lifecycle phases.
- Do not create a root `adapters/` folder unless another tool requires it.

## Exit Conditions

- Adapter drafts are stored or ready to store in `.codex/skills/`.
- `context/adapter-routing.md` indexes when to use them.

## Loop Conditions

- If context is not specific enough, route back to `context-generator` or human review.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. Proposed adapter skills.
2. Trigger conditions.
3. Required context files.
4. Review checklist per adapter.
5. Draft `SKILL.md` content or file changes.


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

