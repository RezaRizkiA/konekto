<?php

declare(strict_types=1);

namespace App\Actions\Bookings;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\ConsultationPackage;
use App\Models\Expert;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

final class GetAvailableSlotsAction
{
  /**
   * @return array<int, array<string, mixed>>
   */
  public function handle(Expert $expert, int $consultationPackageId, int $days = 30): array
  {
    $package = ConsultationPackage::query()
      ->where('id', $consultationPackageId)
      ->where('expert_id', $expert->id)
      ->where('is_active', true)
      ->first();

    if ($package === null) {
      throw ValidationException::withMessages([
        'consultation_package_id' => 'Paket konsultasi tidak valid.',
      ]);
    }

    return $this->generate(
      expert: $expert,
      durationMinutes: (int) $package->duration_minutes,
      days: $days,
    );
  }

  /**
   * @return array<int, array<string, mixed>>
   */
  private function generate(Expert $expert, int $durationMinutes, int $days): array
  {
    $slots = [];
    $now = Carbon::now();

    $dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    $expert->loadMissing('availabilities');

    $availabilityByDay = $expert->availabilities
      ->where('is_available', true)
      ->groupBy('day_of_week');

    $bookings = Appointment::query()
      ->where('expert_id', $expert->id)
      ->whereBetween('appointment_date', [
        $now->toDateString(),
        $now->copy()->addDays($days)->toDateString(),
      ])
      ->whereIn('status', [
        AppointmentStatus::PendingPayment,
        AppointmentStatus::PendingExpert,
        AppointmentStatus::Confirmed,
        AppointmentStatus::InProgress,
      ])
      ->get(['appointment_date', 'start_time', 'end_time']);

    for ($dayOffset = 0; $dayOffset <= $days; $dayOffset++) {
      $date = $now->copy()->addDays($dayOffset)->startOfDay();
      $dayAvailabilities = $availabilityByDay->get($date->dayOfWeek);

      if ($dayAvailabilities === null || $dayAvailabilities->isEmpty()) {
        continue;
      }

      foreach ($dayAvailabilities as $availability) {
        $availableStart = Carbon::parse($date->toDateString() . ' ' . Carbon::parse($availability->start_time)->format('H:i'));
        $availableEnd = Carbon::parse($date->toDateString() . ' ' . Carbon::parse($availability->end_time)->format('H:i'));

        $slotStart = $availableStart->copy();

        while ($slotStart->copy()->addMinutes($durationMinutes)->lte($availableEnd)) {
          $slotEnd = $slotStart->copy()->addMinutes($durationMinutes);

          if ($date->isToday() && $slotStart->lte($now)) {
            $slotStart->addMinutes(30);
            continue;
          }

          $slotStartLabel = $slotStart->format('H:i');
          $slotEndLabel = $slotEnd->format('H:i');

          $hasConflict = $bookings->contains(function (Appointment $booking) use ($date, $slotStartLabel, $slotEndLabel): bool {
            if ($booking->appointment_date->format('Y-m-d') !== $date->format('Y-m-d')) {
              return false;
            }

            $bookingStart = Carbon::parse($booking->start_time)->format('H:i');
            $bookingEnd = Carbon::parse($booking->end_time)->format('H:i');

            return $slotStartLabel < $bookingEnd && $slotEndLabel > $bookingStart;
          });

          if (! $hasConflict) {
            $dayLabel = $dayNames[$date->dayOfWeek];
            $dateLabel = $date->day . ' ' . $monthNames[$date->month - 1];

            $slots[] = [
              'day' => $dayLabel,
              'date' => $dateLabel,
              'time' => $slotStartLabel . ' WIB',
              'full' => "{$dayLabel}, {$dateLabel} {$slotStartLabel} WIB",
              'dateIso' => $date->toDateString(),
              'startTime' => $slotStartLabel,
              'endTime' => $slotEndLabel,
              'durationMinutes' => $durationMinutes,
            ];
          }

          $slotStart->addMinutes(30);
        }
      }
    }

    return $slots;
  }
}
