<?php

declare(strict_types=1);

namespace App\Actions\Bookings;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Models\Appointment;
use App\Models\ConsultationPackage;
use App\Models\Expert;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateBookingAction
{
    /**
     * @param array{
     *     consultation_package_id:int,
     *     date:string,
     *     start_time:string,
     *     description?:string|null
     * } $data
     */
    public function handle(User $user, Expert $expert, array $data): Appointment
    {
        $expert->loadMissing(['user:id,name', 'skills:id']);

        $package = ConsultationPackage::query()
            ->where('id', $data['consultation_package_id'])
            ->where('expert_id', $expert->id)
            ->where('is_active', true)
            ->firstOrFail();

        $appointmentDate = Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay();
        $startTime = Carbon::createFromFormat('H:i', $data['start_time']);
        $endTime = $startTime->copy()->addMinutes((int) $package->duration_minutes);

        $this->ensureWithinAvailability($expert, $appointmentDate, $startTime, $endTime);
        $this->ensureNoScheduleConflict($expert, $appointmentDate, $startTime, $endTime);

        return DB::transaction(function () use ($user, $expert, $package, $appointmentDate, $startTime, $endTime, $data): Appointment {
            return Appointment::create([
                'user_id' => $user->id,
                'expert_id' => $expert->id,
                'skill_id' => $expert->skills->first()?->id,
                'consultation_package_id' => $package->id,
                'type' => AppointmentType::Consultation,
                'title' => "{$package->name} dengan {$expert->user?->name}",
                'description' => $data['description'] ?? null,
                'appointment_date' => $appointmentDate->toDateString(),
                'start_time' => $startTime->format('H:i'),
                'end_time' => $endTime->format('H:i'),
                'duration_minutes' => $package->duration_minutes,
                'status' => AppointmentStatus::PendingPayment,
                'expert_approve_status' => 'pending',
                'notes' => "Paket: {$package->name}",
                'price' => $package->price,
                'currency' => 'IDR',
            ]);
        }, 3);
    }

    private function ensureWithinAvailability(Expert $expert, Carbon $date, Carbon $startTime, Carbon $endTime): void
    {
        $availability = $expert->availabilities()
            ->where('day_of_week', $date->dayOfWeek)
            ->where('is_available', true)
            ->get(['start_time', 'end_time'])
            ->first(function ($availability) use ($startTime, $endTime): bool {
                $availableStart = Carbon::parse($availability->start_time);
                $availableEnd = Carbon::parse($availability->end_time);

                return $startTime->gte($availableStart) && $endTime->lte($availableEnd);
            });

        if ($availability === null) {
            throw ValidationException::withMessages([
                'start_time' => 'Jadwal yang dipilih tidak tersedia untuk expert ini.',
            ]);
        }
    }

    private function ensureNoScheduleConflict(Expert $expert, Carbon $date, Carbon $startTime, Carbon $endTime): void
    {
        $hasConflict = Appointment::query()
            ->where('expert_id', $expert->id)
            ->whereDate('appointment_date', $date->toDateString())
            ->whereIn('status', [
                AppointmentStatus::PendingPayment,
                AppointmentStatus::PendingExpert,
                AppointmentStatus::Confirmed,
                AppointmentStatus::InProgress,
            ])
            ->where(function ($query) use ($startTime, $endTime): void {
                $query
                    ->where('start_time', '<', $endTime->format('H:i'))
                    ->where('end_time', '>', $startTime->format('H:i'));
            })
            ->exists();

        if ($hasConflict) {
            throw ValidationException::withMessages([
                'start_time' => 'Slot waktu ini sudah dibooking. Silakan pilih waktu lain.',
            ]);
        }
    }
}
