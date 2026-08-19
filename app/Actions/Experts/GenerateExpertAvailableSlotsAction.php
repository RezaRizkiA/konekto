<?php

declare(strict_types=1);

namespace App\Actions\Experts;

use App\Actions\Bookings\ExpirePendingPaymentAppointmentsAction;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\AppointmentRescheduleRequest;
use App\Models\ConsultationPackage;
use App\Models\Expert;
use Carbon\Carbon;

final readonly class GenerateExpertAvailableSlotsAction
{
    public function __construct(
        private ExpirePendingPaymentAppointmentsAction $expirePendingPayments,
    ) {}

    /**
     * @return array<int, array<string, string>>
     */
    public function handle(Expert $expert, int $days = 7, ?ConsultationPackage $package = null): array
    {
        $this->expirePendingPayments->handle($expert);

        $slots = [];
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($timezone);
        $bookingCutoff = $now->copy()->addHours((int) config('booking.min_lead_hours', 5));
        $expert->loadMissing('consultationPackages');
        $firstActivePackage = $expert->consultationPackages
            ->where('is_active', true)
            ->sortBy('sort_order')
            ->first();
        $durationMinutes = (int) ($package?->duration_minutes ?? $firstActivePackage?->duration_minutes ?? 60);

        $dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        $availabilityByDay = $expert->availabilities->groupBy('day_of_week');

        $bookings = Appointment::query()
            ->where('expert_id', $expert->id)
            ->whereBetween('appointment_date', [
                $now->toDateString(),
                $now->copy()->addDays($days)->toDateString(),
            ])
            ->where(function ($query) use ($now): void {
                $query
                    ->whereIn('status', [
                        AppointmentStatus::PendingExpert,
                        AppointmentStatus::Confirmed,
                        AppointmentStatus::InProgress,
                    ])
                    ->orWhere(function ($query) use ($now): void {
                        $query
                            ->where('status', AppointmentStatus::PendingPayment)
                            ->where('payment_expires_at', '>', $now);
                    });
            })
            ->get(['appointment_date', 'start_time', 'end_time']);

        $heldRescheduleSlots = AppointmentRescheduleRequest::query()
            ->whereIn('status', ['pending_expert', 'pending_user'])
            ->whereHas('appointment', fn ($query) => $query->where('expert_id', $expert->id))
            ->whereBetween('requested_appointment_date', [
                $now->toDateString(),
                $now->copy()->addDays($days)->toDateString(),
            ])
            ->get(['requested_appointment_date', 'requested_start_time', 'requested_end_time']);

        for ($dayOffset = 0; $dayOffset <= $days; $dayOffset++) {
            $date = $now->copy()->addDays($dayOffset)->startOfDay();
            $dayAvailabilities = $availabilityByDay->get($date->dayOfWeek);

            if ($dayAvailabilities === null || $dayAvailabilities->isEmpty()) {
                continue;
            }

            foreach ($dayAvailabilities as $availability) {
                $start = Carbon::createFromFormat(
                    'Y-m-d H:i',
                    $date->toDateString().' '.Carbon::parse($availability->start_time)->format('H:i'),
                    $timezone,
                );
                $end = Carbon::createFromFormat(
                    'Y-m-d H:i',
                    $date->toDateString().' '.Carbon::parse($availability->end_time)->format('H:i'),
                    $timezone,
                );

                while ($start->copy()->addMinutes($durationMinutes)->lte($end)) {
                    $slotEnd = $start->copy()->addMinutes($durationMinutes);

                    if ($start->lessThan($bookingCutoff)) {
                        $start->addMinutes($durationMinutes);

                        continue;
                    }

                    $slotStartLabel = $start->format('H:i');
                    $slotEndLabel = $slotEnd->format('H:i');

                    $isBooked = $bookings->contains(function (Appointment $booking) use ($date, $slotStartLabel, $slotEndLabel): bool {
                        if ($booking->appointment_date->format('Y-m-d') !== $date->format('Y-m-d')) {
                            return false;
                        }

                        $bookingStart = Carbon::parse($booking->start_time)->format('H:i');
                        $bookingEnd = Carbon::parse($booking->end_time)->format('H:i');

                        return $slotStartLabel < $bookingEnd && $slotEndLabel > $bookingStart;
                    }) || $heldRescheduleSlots->contains(function (AppointmentRescheduleRequest $request) use ($date, $slotStartLabel, $slotEndLabel): bool {
                        if ($request->requested_appointment_date?->format('Y-m-d') !== $date->format('Y-m-d')) {
                            return false;
                        }

                        $heldStart = Carbon::parse($request->requested_start_time)->format('H:i');
                        $heldEnd = Carbon::parse($request->requested_end_time)->format('H:i');

                        return $slotStartLabel < $heldEnd && $slotEndLabel > $heldStart;
                    });

                    $dayLabel = $dayNames[$date->dayOfWeek];
                    $dateLabel = $date->day.' '.$monthNames[$date->month - 1];

                    $slots[] = [
                        'day' => $dayLabel,
                        'date' => $dateLabel,
                        'time' => $slotStartLabel.' WIB',
                        'full' => "{$dayLabel}, {$dateLabel} {$slotStartLabel} WIB",
                        'dateIso' => $date->format('Y-m-d'),
                        'startTime' => $slotStartLabel,
                        'endTime' => $slotEndLabel,
                        'durationMinutes' => $durationMinutes,
                        'isAvailable' => ! $isBooked,
                        'isSoldOut' => $isBooked,
                    ];

                    $start->addMinutes($durationMinutes);
                }
            }
        }

        return $slots;
    }
}
