---
name: security-review
description: Review security-sensitive changes, CI/deploy surfaces, auth, authorization, secrets, dependency, privacy, and data risks.
---

# security-review

## Token Budget

Heavy. Chunk by area: app security, CI/CD, dependency, data, deploy.

## When to Use

- Changes involving auth, permissions, payment, secrets, user data, CI/CD, deploy, external webhooks, file upload, multi-tenant data.
- Before production release.

## Entry Conditions

- The user request matches this skill.
- Required prior outputs are available or explicitly missing.

## Procedure

- Identify trust boundaries.
- Check auth/authorization, input validation, secrets, dependency risk, CI permissions, data exposure, logging, rate limits, webhook verification, file upload risks.
- Recommend mitigations and required verification.

## Exit Conditions

- Security posture is approve/revise/block with explicit reasons.

## Loop Conditions

- If risks require code change, route to `build`.
- If deploy pipeline risk exists, route to `ci-setup` or `deployment-planner`.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. Security findings by severity.
2. Trust boundaries.
3. Required mitigations.
4. Verification/security tests.
5. Release recommendation.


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

