---
name: incident-response
description: Triage, mitigate, recover, and document production incidents while protecting users and data integrity.
---

# incident-response

## Token Budget

Heavy. Keep first response concise; expand during postmortem.

## When to Use

- Production outage, degraded service, data issue, failed deploy, security event, or urgent operational issue.

## Entry Conditions

- Incident symptoms, alerts, logs, or user impact are available.
- If security incident suspected, escalate to human immediately.

## Procedure

- Determine severity and impact.
- Stabilize first: mitigate, disable feature, rollback, scale, or isolate.
- Preserve evidence.
- Verify recovery.
- Create postmortem inputs.
- Do not hide uncertainty.

## Exit Conditions

- Service is recovered or mitigation path is explicit.
- Postmortem is scheduled or started.

## Loop Conditions

- If deploy caused incident, route to `rollback-planner`.
- After recovery, route to `postmortem`.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. Severity and impact.
2. Timeline so far.
3. Immediate mitigation.
4. Rollback decision.
5. Recovery verification.
6. Follow-up actions.
7. Postmortem handoff.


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

