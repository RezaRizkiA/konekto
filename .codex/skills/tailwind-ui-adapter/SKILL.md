---
name: tailwind-ui-adapter
description: Tailwind CSS and UI consistency lens for Konekto responsive layouts, dashboards, booking screens, forms, modals, badges, and status components.
---

# tailwind-ui-adapter

Status: DRAFT

## When to Use

- Visual/UI work in Vue components or Inertia pages.
- Styling, layout, responsive behavior, design consistency, buttons, modals, badges, forms, tables, booking cards, dashboard panels, and landing/discovery sections.

## Required Context

- `context/frontend-rules.md`
- `context/ui-visual-rules.md`
- `context/testing.md`
- Add `context/domain-rules.md` when visual states represent booking/payment/appointment status.

## Rules

- Tailwind CSS is the baseline styling system.
- Current CSS theme defines Inter and Plus Jakarta Sans; Tailwind config still contains a Figtree legacy font entry, so inspect active CSS before changing typography.
- Reuse existing components and visual patterns before introducing new ones.
- Dashboards should stay practical, scan-friendly, and workflow-oriented.
- Booking and payment screens should prioritize status, next action, error recovery, and trust.
- Use existing icon libraries (`lucide-vue-next`, `@iconify/vue`) instead of custom icon markup when possible.
- Keep modals, dropdowns, calendar/time-slot controls, and forms accessible.
- Do not allow text overlap or critical truncation on mobile or desktop.

## Verification

- Run `npm run build` for frontend changes when feasible.
- For substantial visual changes, inspect affected viewport sizes manually or with available tooling.

## Review Checklist

- Existing components were reused where appropriate.
- Loading, empty, disabled, and error states are visually clear.
- Status badges match backend status semantics.
- Forms show validation feedback close to inputs.
- Mobile layout supports booking/payment workflows without hidden critical actions.
