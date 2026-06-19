# Domain Rules

Status: APPROVED

## Domain Model

- Users book consultations with experts.
- Experts have approval status, skills, categories, availability, packages, bank accounts, payouts, appointments, and reviews.
- Appointments are the central workflow entity and connect users, experts, packages, payments, messages, preparation, deliverables, outcomes, support cases, audit events, session artifacts, refund requests, and reschedule requests.
- Payments use Midtrans for snap token creation, notification handling, and status sync.
- Admin can manage expert approval and support/refund/reschedule operations.
- Client/company/team/employee entities exist but need review under the current B2C focus.

## Lifecycle/State Machines

Observed state/status enums include appointment, payment, attendance, availability, expert, user, client, invitation, payout, notification priority, participant role, meeting platform, package difficulty, fee type, and balance transaction type.

Appointment statuses currently include: pending_payment, pending_expert, confirmed, in_progress, completed, cancelled, rejected, expired.

Appointment lifecycle behavior is implemented through booking actions and support helpers such as:

- `CreateBookingAction`
- `CancelBookingAction`
- `ApproveAppointmentByExpertAction`
- `RejectAppointmentByExpertAction`
- `ProcessSessionLifecycleAction`
- `CreateAppointmentRescheduleRequestAction`
- `DecideAppointmentRescheduleRequestAction`
- `CreateAppointmentSupportCaseAction`
- `DecideAppointmentRefundRequestAction`
- `ExecuteApprovedRefundRequestAction`
- `AppointmentWorkflowStatus`
- `AppointmentActionAvailability`

## Role Rules

- Guest can browse public discovery surfaces.
- User role can create bookings, view booking index/checkout, cancel, message, prepare, request reschedule/support/refund, pay, and review through authenticated routes.
- Expert role can access expert routes after onboarding and approval, manage profile/availability, approve/reject/complete appointments, publish outcomes, handle reschedules, and manage bank accounts/payouts.
- Admin role can access admin dashboard, expert review actions, support queue, support notes, reschedule decisions, and refund decisions.

## Invariants

- Users must be authenticated and verified for booking workflows.
- Experts must complete onboarding and be approved for expert dashboard/appointment operations.
- Payment status must be synced or confirmed before unlocking paid-session behavior.
- Appointment ownership/participant access must be enforced for messages, documents, deliverables, outcomes, and reviews.
- Refund/reschedule decisions should preserve auditability and avoid double execution.

## Edge Cases

- Pending payment expiration.
- Midtrans callback retries and manual sync.
- Two-way reschedule proposal/approval/decline.
- Refund approval, gateway retry, and decline.
- Support case creation/resolution.
- Missing meeting link for confirmed appointment.
- Post-session outcome/deliverable publication.
- Email verification before booking.

## Human Review Items

- Confirm whether company/team/employee flows are active or legacy.
- Confirm exact allowed appointment state transitions.
- Confirm refund/payout rules for production.
