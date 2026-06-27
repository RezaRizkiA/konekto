<?php

declare(strict_types=1);

namespace App\Actions\Experts;

use App\Models\Expert;
use App\Models\ExpertAvailability;
use Carbon\Carbon;

final readonly class GetExpertAvailabilityAction
{
    private const DAYS = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    /**
     * Get and format the expert's availability list for all 7 days of the week.
     *
     * @param Expert $expert
     * @return array<int, array{day_of_week: int, day_name: string, is_available: bool, start_time: string, end_time: string}>
     */
    public function handle(Expert $expert): array
    {
        $existingAvailability = ExpertAvailability::where('expert_id', $expert->id)
            ->orderBy('day_of_week')
            ->get()
            ->keyBy('day_of_week');

        return collect(self::DAYS)
            ->map(function (string $dayName, int $dayOfWeek) use ($existingAvailability): array {
                $existing = $existingAvailability->get($dayOfWeek);

                return [
                    'day_of_week'  => $dayOfWeek,
                    'day_name'     => $dayName,
                    'is_available' => (bool) ($existing?->is_available ?? false),
                    'start_time'   => $existing?->start_time
                        ? Carbon::parse($existing->start_time)->format('H:i')
                        : '09:00',
                    'end_time'     => $existing?->end_time
                        ? Carbon::parse($existing->end_time)->format('H:i')
                        : '17:00',
                ];
            })
            ->values()
            ->toArray();
    }
}
