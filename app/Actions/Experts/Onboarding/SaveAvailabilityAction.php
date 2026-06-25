<?php

declare(strict_types=1);

namespace App\Actions\Experts\Onboarding;

use App\Models\Expert;
use App\Models\ExpertAvailability;
use App\Models\User;

final class SaveAvailabilityAction
{
    public function handle(array $data, User $user): void
    {
        $expert = Expert::where('user_id', $user->id)->firstOrFail();

        foreach ($data['availability'] as $slot) {
            ExpertAvailability::updateOrCreate(
                [
                    'expert_id'  => $expert->id,
                    'day_of_week' => $slot['day_of_week'],
                ],
                [
                    'is_available' => $slot['is_available'],
                    'start_time'   => $slot['is_available'] ? $slot['start_time'] : null,
                    'end_time'     => $slot['is_available'] ? $slot['end_time'] : null,
                ]
            );
        }
    }
}
