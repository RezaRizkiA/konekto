# Frontend Rules

Status: APPROVED

## Conventions

- Frontend is Vue 3 + Inertia + TypeScript.
- Inertia pages live in `resources/js/Pages`.
- Reusable components live in `resources/js/Components`, with domain folders for Bookings, Experts, Dashboard, Admin, Layout, Shared, UI, and DataTable.
- Both `resources/js/Composables` and `resources/js/composables` currently exist; inspect nearby files before adding a new composable.
- Shared TypeScript contracts live in `resources/js/types`; schemas live in `resources/js/Schemas`.
- Use Ziggy route helpers where existing pages/components do.
- Use existing UI components (`KButton`, `BaseButton`, modals, data table, status badges) before adding new component patterns.

## UI State

- Preserve loading, empty, disabled, success, and error states around booking/payment/workflow actions.
- Avoid optimistic updates for payment/refund/reschedule unless server confirmation exists.
- Booking detail pages have tabbed workflows; keep state transitions visible and reversible when the backend allows it.
- Realtime updates should respect existing Echo/Reverb integration rather than polling by default.

## Accessibility

- Maintain labels/aria attributes on interactive controls, especially booking calendar, modals, forms, and icon buttons.
- Ensure mobile and desktop layouts do not overlap or truncate critical booking/payment text.
- Keep keyboard and focus behavior intact for dialogs and dropdowns.

## Tests/Build

- `npm run build` performs `vue-tsc`, client Vite build, and SSR Vite build.
- There is no discovered frontend unit/e2e test command yet.
- UI changes should at minimum run `npm run build` when feasible.
