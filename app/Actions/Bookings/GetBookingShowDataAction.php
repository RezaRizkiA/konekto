<?php

declare(strict_types=1);

namespace App\Actions\Bookings;

use App\Http\Resources\Booking\BookingShowResource;
use App\Models\Appointment;
use App\Models\User;

final class GetBookingShowDataAction
{
    /**
     * @return array<string, mixed>
     */
    public function handle(User $user, Appointment $appointment): array
    {
        $appointment->load([
            'user:id,name,email,avatar',
            'expert.user:id,name,email,avatar',
            'consultationPackage',
            'skill:id,name',
        ]);

        abort_unless(
            $appointment->user_id === $user->id ||
              $appointment->expert?->user_id === $user->id,
            403
        );

        return [
            'auth' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar' => $user->avatar,
                ],
            ],
            'booking' => BookingShowResource::make($appointment)->resolve(),
        ];
    }
}
