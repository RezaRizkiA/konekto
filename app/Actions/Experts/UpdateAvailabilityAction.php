<?php

declare(strict_types=1);

namespace App\Actions\Experts;

use App\Models\Expert;
use App\Models\ExpertAvailability;
use Illuminate\Support\Facades\DB;

final readonly class UpdateAvailabilityAction
{
    /**
     * Update the expert's availability schedule.
     *
     * @param array{availability: array<int, array{day_of_week: int, is_available: bool, start_time: ?string, end_time: ?string}>} $data
     * @param Expert $expert
     * @return void
     */
    public function handle(array $data, Expert $expert): void
    {
        DB::transaction(function () use ($data, $expert): void {
            foreach ($data['availability'] as $slot) {
                ExpertAvailability::updateOrCreate(
                    [
                        'expert_id'   => $expert->id,
                        'day_of_week' => $slot['day_of_week'],
                    ],
                    [
                        'is_available' => $slot['is_available'],
                        'start_time'   => $slot['is_available'] ? $slot['start_time'] : null,
                        'end_time'     => $slot['is_available'] ? $slot['end_time'] : null,
                    ]
                );
            }
        });
    }
}
