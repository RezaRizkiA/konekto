---
name: postmortem
description: Analyze an incident after recovery and produce durable prevention actions and context updates.
---

# postmortem

## Token Budget

Heavy. Chunk if incident is complex.

## When to Use

- After incident-response.
- After failed production deploy or major reliability event.

## Entry Conditions

- The user request matches this skill.
- Required prior outputs are available or explicitly missing.

## Procedure

- Build timeline.
- Identify root cause and contributing factors.
- Document user impact.
- Identify detection gaps, prevention actions, test/monitoring additions, process changes.
- Prepare context updates.

## Exit Conditions

- Postmortem is actionable and has owners/follow-ups.
- Durable lessons are ready for `context-updater`.

## Loop Conditions

- If root cause is unknown, route to deeper `test-debug`, logs analysis, or human escalation.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. What happened.
2. User impact.
3. Root cause.
4. Detection gap.
5. Prevention actions.
6. Test/monitoring to add.
7. Context-updater inputs.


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

