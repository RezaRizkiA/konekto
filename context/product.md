# Product Context

Status: APPROVED

## Product Purpose

The current primary product direction appears to be a B2C consultation platform connecting users with experts.

The repository also contains company, team, employee, and client-related models and workflows. Their current product status requires human validation before being treated as active scope.

## Target Users and Roles

- Guest: browses landing page, categories, featured experts, and public expert profiles.
- User: books consultations, pays, manages booking lifecycle, messages, preparation, reschedule/refund requests, deliverables, outcomes, and reviews.
- Expert: completes onboarding, manages profile, skills/pricing, availability, appointments, session artifacts, outcomes, bank accounts, payouts, and reviews.
- Admin: reviews experts, monitors dashboard/support queue, handles support notes, reschedule and refund decisions.
- Client owner/employee: present in code and database, but product status for current B2C focus needs human review.

## Core Journeys

- Guest discovers experts from landing, category, search, and profile pages.
- User registers/verifies email, optionally completes onboarding/profile, books a package, pays through Midtrans, and tracks booking status.
- Expert registers, completes onboarding, waits for approval, manages availability/profile, approves or rejects appointments, handles reschedules, publishes outcomes, and tracks payouts.
- Admin approves/rejects/suspends/reactivates experts and handles support, refund, and reschedule workflows.
- Realtime and notification surfaces inform users/experts about appointment, payment, support, and message events.

## MVP Scope

- B2C user to expert discovery and booking.
- Expert onboarding and admin approval.
- Appointment lifecycle: pending_payment, pending_expert, confirmed, in_progress, completed, cancelled, rejected, expired.
- Midtrans payment and refund support.
- Notifications, messages, preparation documents, deliverables, outcomes, reviews.

## Out of Scope Until Reviewed

- Expanding company/team/employee B2B features.
- Production release rules beyond the draft delivery notes.
- New payment provider or multi-currency behavior.
- New role/permission model without security and architecture review.

## Success Criteria

- Users can find a suitable expert and complete a paid consultation without manual support.
- Experts can manage availability and appointment lifecycle with clear status feedback.
- Admin can resolve approval/support/refund/reschedule cases.
- Tests exist around critical booking, payment, auth, and realtime behavior.

## Human Review Items

- Confirm whether B2B company/team/employee functionality remains active, hidden, deprecated, or future scope.
- Confirm primary database for all environments.
- Confirm production payment, refund, and payout operating rules.
