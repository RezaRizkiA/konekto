<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Appointment;
use App\Models\User;

final class BroadcastChannelAuthorization
{
    public static function canAccessUserChannel(User $user, int|string $userId): bool
    {
        return (int) $user->id === (int) $userId || $user->hasRole('admin');
    }

    public static function canAccessAppointmentChannel(User $user, int|string $appointmentId): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return Appointment::query()
            ->whereKey((int) $appointmentId)
            ->where(function ($query) use ($user): void {
                $query
                    ->where('user_id', $user->id)
                    ->orWhereHas('expert', fn ($query) => $query->where('user_id', $user->id));
            })
            ->exists();
    }
}
