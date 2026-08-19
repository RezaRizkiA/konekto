<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Enums\AppointmentStatus;
use App\Events\AppointmentUpdated;
use App\Models\Appointment;
use App\Models\User;
use App\Services\Notifications\NotificationService;
use App\Support\AppointmentAuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class ForceCompleteAppointmentAction
{
    public function __construct(
        private NotificationService $notifications,
    ) {}

    public function handle(Appointment $appointment, User $actor): Appointment
    {
        if ($appointment->status === AppointmentStatus::Completed || $appointment->status === AppointmentStatus::Cancelled) {
            throw ValidationException::withMessages([
                'appointment' => 'Janji temu sudah selesai atau sudah dibatalkan.',
            ]);
        }

        DB::transaction(function () use ($appointment, $actor): void {
            $appointment->loadMissing(['expert', 'user']);

            $appointment->forceFill([
                'status' => AppointmentStatus::Completed,
                'completed_at' => now(),
                'post_session_checked_at' => $appointment->post_session_checked_at ?? now(),
            ])->save();

            $this->notifications->create(
                user: $appointment->user_id,
                type: 'appointment_completed',
                title: 'Sesi selesai',
                message: 'Sesi konsultasi diselesaikan secara administratif oleh administrator.',
                actionUrl: route('user.appointment.show', ['appointment' => $appointment->id], false),
                actionText: 'Lihat Booking',
                data: ['appointment_id' => $appointment->id],
                priority: 'normal',
                icon: 'calendar',
                notifiable: $appointment,
            );

            if ($appointment->expert?->user_id !== null) {
                $this->notifications->create(
                    user: $appointment->expert->user_id,
                    type: 'appointment_completed',
                    title: 'Sesi selesai',
                    message: 'Sesi konsultasi diselesaikan secara administratif oleh administrator.',
                    actionUrl: route('expert.appointment.show', ['appointment' => $appointment->id], false),
                    actionText: 'Lihat Booking',
                    data: ['appointment_id' => $appointment->id],
                    priority: 'normal',
                    icon: 'calendar',
                    notifiable: $appointment,
                );
            }

            AppointmentAuditLogger::log(
                appointment: $appointment,
                eventType: AppointmentAuditLogger::MEETING_COMPLETED,
                actor: $actor,
                actorRole: 'admin',
            );
        }, 3);

        broadcast(new AppointmentUpdated($appointment, 'completed'));

        return $appointment;
    }
}
