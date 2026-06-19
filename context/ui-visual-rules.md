# UI Visual Rules

Status: APPROVED

## Design Direction

The app mixes marketing/discovery pages with operational dashboards for users, experts, and admins. Keep dashboards practical, scan-friendly, and workflow-oriented. Booking and payment screens should prioritize clarity, status, next action, and error recovery over decorative composition.

## Tokens and Components

- Tailwind CSS is the styling baseline.
- Current CSS theme defines Inter and Plus Jakarta Sans; Tailwind config still contains a Figtree legacy font entry, so inspect active CSS before changing typography.
- Existing reusable components include UI buttons/modals, shared dropdowns, notification dropdown, data table, dashboard shells, booking cards/tabs/status pills, and expert profile/booking components.
- Icons are available through `lucide-vue-next` and `@iconify/vue`.
- Use existing button, modal, badge, status, data table, and layout components before introducing a new pattern.

## Interaction Rules

- Booking flows need clear disabled/loading states to prevent duplicate actions.
- Payment actions must show failure and expiry states clearly.
- Dialogs and dropdowns need accessible focus and close behavior.
- Calendar/time slot controls must be usable on mobile.
- Notification and realtime updates should not obscure primary workflow actions.

## Visual Definition of Done

- Critical text does not overlap or truncate on mobile/desktop.
- Role-specific dashboards show clear empty states and next actions.
- Status badges match backend status semantics.
- Forms expose validation errors near fields.
- Build passes with `npm run build` for frontend changes.
