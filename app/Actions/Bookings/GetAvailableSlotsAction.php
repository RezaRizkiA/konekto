<?php

declare(strict_types=1);

namespace App\Actions\Bookings;

use App\Enums\AppointmentStatus;
use App\Enums\ExpertStatus;
use App\Models\Appointment;
use App\Models\AppointmentRescheduleRequest;
use App\Models\ConsultationPackage;
use App\Models\Expert;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

final readonly class GetAvailableSlotsAction
{
    public function __construct(
        private ExpirePendingPaymentAppointmentsAction $expirePendingPayments,
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function handle(Expert $expert, int $consultationPackageId, ?int $skillId = null, int $days = 30): array
    {
        abort_unless($expert->status === ExpertStatus::Approved, 404);

        $this->expirePendingPayments->handle($expert);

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

        if ($skillId !== null) {
            $skill = $expert->skills()
                ->where('skills.id', $skillId)
                ->first(['skills.id', 'skills.sub_category_id']);

            if ($skill === null) {
                throw ValidationException::withMessages([
                    'skill_id' => 'Keahlian/Topik yang dipilih tidak valid untuk expert ini.',
                ]);
            }

            if ((int) $package->subcategory_id !== (int) $skill->sub_category_id) {
                throw ValidationException::withMessages([
                    'consultation_package_id' => 'Paket konsultasi tidak sesuai dengan topik yang dipilih.',
                ]);
            }
        }

        return $this->generate(
            expert: $expert,
            durationMinutes: (int) ($package->duration_minutes ?? 60),
            days: $days,
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function generate(Expert $expert, int $durationMinutes, int $days): array
    {
        $slots = [];
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($timezone);
        $bookingCutoff = $now->copy()->addHours((int) config('booking.min_lead_hours', 5));

        $dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        $expert->loadMissing(['availabilities', 'user']);

        $availabilityByDay = $expert->availabilities
            ->where('is_available', true)
            ->groupBy('day_of_week');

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

        // Fetch Google Calendar events if the expert user is connected
        $googleEvents = [];
        $expertUser = $expert->user;
        if ($expertUser !== null && $expertUser->calendar_connected) {
            try {
                $googleEvents = app(\App\Services\GoogleCalendarService::class)->getEvents(
                    user: $expertUser,
                    startDate: $now->copy()->startOfDay(),
                    endDate: $now->copy()->addDays($days)->endOfDay()
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Gagal mengambil Google Calendar events untuk availabilities: ' . $e->getMessage());
            }
        }

        for ($dayOffset = 0; $dayOffset <= $days; $dayOffset++) {
            $date = $now->copy()->addDays($dayOffset)->startOfDay();
            $dayAvailabilities = $availabilityByDay->get($date->dayOfWeek);

            if ($dayAvailabilities === null || $dayAvailabilities->isEmpty()) {
                continue;
            }

            foreach ($dayAvailabilities as $availability) {
                $availableStart = Carbon::createFromFormat(
                    'Y-m-d H:i',
                    $date->toDateString().' '.Carbon::parse($availability->start_time)->format('H:i'),
                    $timezone,
                );
                $availableEnd = Carbon::createFromFormat(
                    'Y-m-d H:i',
                    $date->toDateString().' '.Carbon::parse($availability->end_time)->format('H:i'),
                    $timezone,
                );

                $slotStart = $availableStart->copy();

                while ($slotStart->copy()->addMinutes($durationMinutes)->lte($availableEnd)) {
                    $slotEnd = $slotStart->copy()->addMinutes($durationMinutes);

                    if ($slotStart->lessThan($bookingCutoff)) {
                        $slotStart->addMinutes($durationMinutes);

                        continue;
                    }

                    $slotStartLabel = $slotStart->format('H:i');
                    $slotEndLabel = $slotEnd->format('H:i');

                    // Check conflict with local bookings or reschedule requests
                    $hasConflict = $bookings->contains(function (Appointment $booking) use ($date, $slotStartLabel, $slotEndLabel): bool {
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

                    // Check conflict with Google Calendar events
                    if (! $hasConflict && ! empty($googleEvents)) {
                        foreach ($googleEvents as $event) {
                            $eventStart = $event['start'];
                            $eventEnd = $event['end'];

                            if ($slotStart->lt($eventEnd) && $slotEnd->gt($eventStart)) {
                                $hasConflict = true;
                                break;
                            }
                        }
                    }

                    $dayLabel = $dayNames[$date->dayOfWeek];
                    $dateLabel = $date->day.' '.$monthNames[$date->month - 1];

                    $slots[] = [
                        'day' => $dayLabel,
                        'date' => $dateLabel,
                        'time' => $slotStartLabel.' WIB',
                        'full' => "{$dayLabel}, {$dateLabel} {$slotStartLabel} WIB",
                        'dateIso' => $date->toDateString(),
                        'startTime' => $slotStartLabel,
                        'endTime' => $slotEndLabel,
                        'durationMinutes' => $durationMinutes,
                        'isAvailable' => ! $hasConflict,
                        'isSoldOut' => $hasConflict,
                    ];

                    $slotStart->addMinutes($durationMinutes);
                }
            }
        }

        return $slots;
    }
}
