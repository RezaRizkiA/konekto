<?php

declare(strict_types=1);

namespace App\Actions\Bookings;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\User;
use App\Support\AppointmentAuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class CancelBookingAction
{
    public function handle(Appointment $appointment, User $user): Appointment
    {
        if ($appointment->status !== AppointmentStatus::PendingPayment) {
            throw ValidationException::withMessages([
                'booking' => 'Booking ini tidak dapat dibatalkan.',
            ]);
        }

        return DB::transaction(function () use ($appointment, $user): Appointment {
            $appointment->update([
                'status' => AppointmentStatus::Cancelled,
                'cancelled_by_user_id' => $user->id,
                'cancellation_reason' => 'Dibatalkan oleh user sebelum pembayaran.',
                'cancelled_at' => now(),
            ]);

            $appointment->transactions()
                ->where('payment_status', PaymentStatus::Pending)
                ->get()
                ->each(function ($transaction) use ($user): void {
                    $metadata = $transaction->metadata ?? [];
                    $metadata['cancelled_by_user_id'] = $user->id;
                    $metadata['cancelled_at'] = now()->toDateTimeString();
                    $metadata['cancellation_reason'] = 'Dibatalkan oleh user sebelum pembayaran.';

                    $transaction->update([
                        'payment_status' => PaymentStatus::Cancelled,
                        'metadata' => $metadata,
                    ]);
                });

            $appointment->refresh();

            AppointmentAuditLogger::log(
                appointment: $appointment,
                eventType: AppointmentAuditLogger::BOOKING_CANCELLED,
                actor: $user,
                actorRole: 'user',
                metadata: ['reason' => 'Dibatalkan oleh user sebelum pembayaran.'],
            );

            return $appointment;
        }, 3);
    }
}
