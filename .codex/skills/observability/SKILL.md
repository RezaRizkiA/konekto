---
name: observability
description: Plan or review logs, metrics, alerts, smoke checks, dashboards, and incident detection for app and delivery health.
---

# observability

## Token Budget

Medium.

## When to Use

- Before/after production release.
- When adding new workflows that need monitoring.
- After incidents to add detection/prevention.

## Entry Conditions

- The user request matches this skill.
- Required prior outputs are available or explicitly missing.

## Procedure

- Identify key user journeys, technical health signals, business metrics, logs, alerts, dashboards, smoke probes, SLO/SLA expectations.
- Include DORA metrics when delivery performance matters.

## Exit Conditions

- Observability gaps and actions are explicit.

## Loop Conditions

- If missing instrumentation requires code, route to `build`.
- If incident prevention rules change, route to `context-updater`.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. Signals to monitor.
2. Logs/metrics/alerts.
3. Smoke checks.
4. Dashboard needs.
5. Incident triggers.
6. Context updates needed.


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

