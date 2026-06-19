---
name: design-taste
description: Review UI/UX quality, hierarchy, layout, visual consistency, accessibility, and design-system fit.
---

# design-taste

## Token Budget

Medium. Scope by page/component.

## When to Use

- UI refactor, visual design, design system, dashboard, landing page, forms, empty/loading/error states.
- As an adapter/lens during plan, build, or review.

## Entry Conditions

- The user request matches this skill.
- Required prior outputs are available or explicitly missing.

## Procedure

- Read UI visual rules if approved.
- Assess hierarchy, spacing, color, typography, interaction states, responsiveness, accessibility, component consistency.
- Prefer product-appropriate, not decorative, UI.
- Avoid redesign outside scope.

## Exit Conditions

- UI recommendations are scoped and actionable.

## Loop Conditions

- If changes needed, route to `plan` or `build`.
- If design system rules change, route to `context-updater`.

## Escalation Conditions

- Escalate to human when requirements conflict, data loss is possible, production risk appears, or safe verification is not possible.

## Required Output

1. Visual findings.
2. Priority fixes.
3. Component/token recommendations.
4. Accessibility/responsive risks.
5. Definition of done.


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

