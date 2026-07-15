<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Actions\Bookings\CreateAppointmentSupportCaseAction;
use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Events\RefundRequestUpdated;
use App\Models\Appointment;
use App\Models\AppointmentRefundRequest;
use App\Models\User;
use App\Support\AppointmentAuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class ForceCancelAppointmentAction
{
    public function __construct(
        private CreateAppointmentSupportCaseAction $supportCases,
    ) {}

    public function handle(Appointment $appointment, User $actor, string $reason): Appointment
    {
        if ($appointment->status === AppointmentStatus::Completed || $appointment->status === AppointmentStatus::Cancelled) {
            throw ValidationException::withMessages([
                'appointment' => 'Janji temu sudah selesai atau sudah dibatalkan.',
            ]);
        }

        $cancelledAppointment = DB::transaction(function () use ($appointment, $actor, $reason): Appointment {
            $appointment->loadMissing('transaction');

            $appointment->update([
                'status' => AppointmentStatus::Cancelled,
                'cancelled_by_user_id' => $actor->id,
                'cancellation_reason' => $reason,
                'cancelled_at' => now(),
            ]);

            // If payment is pending, we also cancel the transaction
            if ($appointment->transaction && $appointment->transaction->payment_status === PaymentStatus::Pending) {
                $metadata = $appointment->transaction->metadata ?? [];
                $metadata['cancelled_by_admin_id'] = $actor->id;
                $metadata['cancelled_at'] = now()->toDateTimeString();
                $metadata['cancellation_reason'] = $reason;

                $appointment->transaction->update([
                    'payment_status' => PaymentStatus::Cancelled,
                    'metadata' => $metadata,
                ]);
            }

            // If payment is paid, we trigger a refund request automatically
            if ($appointment->transaction && $appointment->transaction->payment_status === PaymentStatus::Paid) {
                $supportCase = $this->supportCases->handle(
                    appointment: $appointment,
                    type: 'refund_request',
                    openedBy: $actor,
                    description: $reason,
                );

                $refundRequest = AppointmentRefundRequest::query()->create([
                    'appointment_id' => $appointment->id,
                    'transaction_id' => $appointment->transaction->id,
                    'support_case_id' => $supportCase->id,
                    'requested_by_user_id' => $actor->id,
                    'amount' => $appointment->transaction->amount,
                    'reason' => $reason,
                    'status' => 'in_review',
                    'waiting_on' => 'admin',
                ]);

                broadcast(new RefundRequestUpdated($refundRequest, 'created'));
            }

            AppointmentAuditLogger::log(
                appointment: $appointment,
                eventType: AppointmentAuditLogger::BOOKING_CANCELLED,
                actor: $actor,
                actorRole: 'admin',
                metadata: ['reason' => $reason],
            );

            return $appointment->refresh();
        });

        // Delete Google Calendar Event (after DB commit)
        try {
            app(\App\Services\GoogleCalendarService::class)->deleteEvent($cancelledAppointment);
        } catch (\Throwable $e) {
            report($e);
        }

        return $cancelledAppointment;
    }
}
