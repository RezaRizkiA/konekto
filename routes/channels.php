<?php

use App\Support\BroadcastChannelAuthorization;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('user.{userId}', function ($user, int $userId): bool {
    return BroadcastChannelAuthorization::canAccessUserChannel($user, $userId);
});

Broadcast::channel('private-user.{userId}', function ($user, int $userId): bool {
    return BroadcastChannelAuthorization::canAccessUserChannel($user, $userId);
});

Broadcast::channel('appointments.{appointmentId}', function ($user, int $appointmentId): bool {
    return BroadcastChannelAuthorization::canAccessAppointmentChannel($user, $appointmentId);
});

Broadcast::channel('private-appointments.{appointmentId}', function ($user, int $appointmentId): bool {
    return BroadcastChannelAuthorization::canAccessAppointmentChannel($user, $appointmentId);
});
