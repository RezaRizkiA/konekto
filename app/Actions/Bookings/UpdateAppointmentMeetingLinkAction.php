<?php

declare(strict_types=1);

namespace App\Actions\Bookings;

use App\Enums\AppointmentStatus;
use App\Enums\MeetingPlatform;
use App\Events\AppointmentUpdated;
use App\Models\Appointment;
use App\Models\User;
use App\Support\AppointmentAuditLogger;

final class UpdateAppointmentMeetingLinkAction
{
    public function handle(
        Appointment $appointment,
        User $expertUser,
        string $meetingLink,
        MeetingPlatform $meetingPlatform,
    ): Appointment {
        $appointment->loadMissing('expert');

        abort_unless($appointment->expert?->user_id === $expertUser->id, 403);
        abort_unless(
            in_array(
                $appointment->status,
                [AppointmentStatus::Confirmed, AppointmentStatus::InProgress],
                true,
            ),
            422,
            'Link meeting hanya bisa diatur untuk booking terkonfirmasi atau sedang berlangsung.',
        );

        $appointment->forceFill([
            'meeting_link' => $meetingLink,
            'meeting_platform' => $meetingPlatform,
        ])->save();

        broadcast(new AppointmentUpdated($appointment, 'meeting_link_updated'));

        AppointmentAuditLogger::log(
            appointment: $appointment,
            eventType: AppointmentAuditLogger::MEETING_LINK_UPDATED,
            actor: $expertUser,
            actorRole: 'expert',
            metadata: [
                'meeting_platform' => $meetingPlatform->value,
            ],
        );

        // Sync update to Google Calendar
        app(\App\Services\GoogleCalendarService::class)->updateEvent($appointment);

        return $appointment;
    }
}
