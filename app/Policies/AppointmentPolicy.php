<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

final class AppointmentPolicy
{
    public function view(User $user, Appointment $appointment): bool
    {
        if ($user->hasRole('admin') || $user->hasRole('operations_admin')) {
            return true;
        }

        if ($appointment->user_id === $user->id) {
            return true;
        }

        if ($user->hasRole('expert')) {
            return $appointment->expert()
                ->where('user_id', $user->id)
                ->exists();
        }

        return false;
    }
}
