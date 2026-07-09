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
    public function __construct(
        private \App\Services\Payments\MidtransSnapApi $midtrans,
    ) {}

    public function handle(Appointment $appointment, User $user): Appointment
    {
        $pendingTransactions = [];

        $resultAppointment = DB::transaction(function () use ($appointment, $user, &$pendingTransactions): Appointment {
            $lockedAppointment = Appointment::query()
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedAppointment->status !== AppointmentStatus::PendingPayment) {
                throw ValidationException::withMessages([
                    'booking' => 'Booking ini tidak dapat dibatalkan.',
                ]);
            }

            $lockedAppointment->update([
                'status' => AppointmentStatus::Cancelled,
                'cancelled_by_user_id' => $user->id,
                'cancellation_reason' => 'Dibatalkan oleh user sebelum pembayaran.',
                'cancelled_at' => now(),
            ]);

            $pendingTransactions = $lockedAppointment->transactions()
                ->where('payment_status', PaymentStatus::Pending)
                ->lockForUpdate()
                ->get();

            $pendingTransactions->each(function ($transaction) use ($user): void {
                $metadata = $transaction->metadata ?? [];
                $metadata['cancelled_by_user_id'] = $user->id;
                $metadata['cancelled_at'] = now()->toDateTimeString();
                $metadata['cancellation_reason'] = 'Dibatalkan oleh user sebelum pembayaran.';

                $transaction->update([
                    'payment_status' => PaymentStatus::Cancelled,
                    'metadata' => $metadata,
                ]);
            });

            $lockedAppointment->refresh();

            AppointmentAuditLogger::log(
                appointment: $lockedAppointment,
                eventType: AppointmentAuditLogger::BOOKING_CANCELLED,
                actor: $user,
                actorRole: 'user',
                metadata: ['reason' => 'Dibatalkan oleh user sebelum pembayaran.'],
            );

            return $lockedAppointment;
        }, 3);

        // Cancel Midtrans transactions outside DB transaction block
        foreach ($pendingTransactions as $transaction) {
            try {
                $this->midtrans->cancelTransaction($transaction);
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning('Midtrans Cancel API failed during booking cancellation', [
                    'transaction_id' => $transaction->id,
                    'order_id' => $this->midtrans->orderId($transaction),
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $resultAppointment;
    }
}

