# Workflow Context

Status: APPROVED

## Branches

Existing project without approved context:

```text
workflow-router -> project-discovery -> context-generator -> adapter-generator -> context-review -> human review
```

After context is approved:

```text
workflow-router -> relevant lifecycle skill -> adapter lenses -> build/test -> review
```

High-risk product/domain changes:

```text
spec -> spec-review -> devils-advocate -> plan -> architecture-review -> build -> test-debug -> review -> security-review
```

High-risk production, payment, auth, privacy, or deployment changes should add deployment-planner and rollback-planner before shipping.

## Loop Rules

- If context is missing, template, draft, or stale, do not treat it as final truth.
- If discovery contradicts context, inspect code and ask for human review before durable updates.
- If build or tests fail, route through `test-debug` before claiming completion.
- If review finds correctness/security risks, loop back to build or plan.
- If a change touches production payment, auth, permissions, privacy, or deployment, add security/delivery/rollback review.

## Definition of Ready

- Relevant route/model/component/test files have been inspected.
- Role, lifecycle, and data ownership boundaries are known.
- Risk level is clear enough to choose skill path.
- For major domain decisions, human approval has been captured.

## Definition of Done

- Smallest safe change implemented.
- Relevant tests/build/lint/typecheck run, or reason not run is stated.
- Files changed are summarized.
- Assumptions and remaining risks are stated.
- Context/shared state changes are reported.
