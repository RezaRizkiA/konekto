<?php

declare(strict_types=1);

namespace App\Actions\Bookings;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\Expert;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final readonly class ExpirePendingPaymentAppointmentsAction
{
    public function handle(?Expert $expert = null): int
    {
        $expiredCount = 0;

        Appointment::query()
            ->when($expert instanceof Expert, fn (Builder $query) => $query->where('expert_id', $expert->id))
            ->where('status', AppointmentStatus::PendingPayment)
            ->whereNotNull('payment_expires_at')
            ->where('payment_expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($appointments) use (&$expiredCount): void {
                foreach ($appointments as $appointment) {
                    if ($this->expireAppointment($appointment)) {
                        $expiredCount++;
                    }
                }
            });

        return $expiredCount;
    }

    public function expireAppointmentIfPastDue(Appointment $appointment): bool
    {
        if (
            $appointment->status !== AppointmentStatus::PendingPayment ||
            $appointment->payment_expires_at === null ||
            $appointment->payment_expires_at->isFuture()
        ) {
            return false;
        }

        return $this->expireAppointment($appointment);
    }

    private function expireAppointment(Appointment $appointment): bool
    {
        return DB::transaction(function () use ($appointment): bool {
            $lockedAppointment = Appointment::query()
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->first();

            if (
                ! $lockedAppointment instanceof Appointment ||
                $lockedAppointment->status !== AppointmentStatus::PendingPayment ||
                $lockedAppointment->payment_expires_at === null ||
                $lockedAppointment->payment_expires_at->isFuture()
            ) {
                return false;
            }

            $hasPaidTransaction = $lockedAppointment->transactions()
                ->where('payment_status', PaymentStatus::Paid)
                ->exists();

            if ($hasPaidTransaction) {
                $lockedAppointment->update([
                    'status' => AppointmentStatus::PendingExpert,
                ]);

                return false;
            }

            $lockedAppointment->transactions()
                ->where('payment_status', PaymentStatus::Pending)
                ->update([
                    'payment_status' => PaymentStatus::Expired,
                ]);

            $lockedAppointment->update([
                'status' => AppointmentStatus::Expired,
            ]);

            return true;
        }, 3);
    }
}
