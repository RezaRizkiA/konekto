<?php

declare(strict_types=1);

namespace App\Actions\Experts;

use App\Models\Appointment;
use App\Models\Expert;
use Carbon\Carbon;

final class GenerateExpertAvailableSlotsAction
{
    /**
     * @return array<int, array<string, string>>
     */
    public function handle(Expert $expert, int $days = 7): array
    {
        $slots = [];
        $now = Carbon::now();

        $dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        $availabilityByDay = $expert->availabilities->groupBy('day_of_week');

        $bookings = Appointment::query()
            ->where('expert_id', $expert->id)
            ->whereBetween('appointment_date', [
                $now->toDateString(),
                $now->copy()->addDays($days)->toDateString(),
            ])
            ->whereIn('status', ['pending_payment', 'pending_expert', 'confirmed', 'in_progress'])
            ->get(['appointment_date', 'start_time', 'end_time']);

        for ($dayOffset = 1; $dayOffset <= $days; $dayOffset++) {
            $date = $now->copy()->addDays($dayOffset);
            $dayAvailabilities = $availabilityByDay->get($date->dayOfWeek);

            if ($dayAvailabilities === null || $dayAvailabilities->isEmpty()) {
                continue;
            }

            foreach ($dayAvailabilities as $availability) {
                $start = Carbon::parse($availability->start_time);
                $end = Carbon::parse($availability->end_time);

                while ($start->copy()->addHour()->lte($end)) {
                    $slotEnd = $start->copy()->addHour();

                    $slotStartLabel = $start->format('H:i');
                    $slotEndLabel = $slotEnd->format('H:i');

                    $isBooked = $bookings->contains(function (Appointment $booking) use ($date, $slotStartLabel, $slotEndLabel): bool {
                        if ($booking->appointment_date->format('Y-m-d') !== $date->format('Y-m-d')) {
                            return false;
                        }

                        $bookingStart = Carbon::parse($booking->start_time)->format('H:i');
                        $bookingEnd = Carbon::parse($booking->end_time)->format('H:i');

                        return $slotStartLabel < $bookingEnd && $slotEndLabel > $bookingStart;
                    });

                    if (! $isBooked) {
                        $dayLabel = $dayNames[$date->dayOfWeek];
                        $dateLabel = $date->day.' '.$monthNames[$date->month - 1];

                        $slots[] = [
                            'day' => $dayLabel,
                            'date' => $dateLabel,
                            'time' => $slotStartLabel.' WIB',
                            'full' => "{$dayLabel}, {$dateLabel} {$slotStartLabel} WIB",
                            'dateIso' => $date->format('Y-m-d'),
                            'startTime' => $slotStartLabel,
                        ];
                    }

                    $start->addHour();
                }
            }
        }

        return $slots;
    }
}
