<?php

declare(strict_types=1);

namespace App\Actions\Bookings;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Events\AppointmentUpdated;
use App\Models\Appointment;
use App\Models\User;
use App\Services\Notifications\NotificationService;
use App\Support\AppointmentAuditLogger;
use App\Support\AppointmentSessionWindow;
use Illuminate\Support\Facades\DB;

final readonly class CompleteAppointmentByExpertAction
{
    public function __construct(
        private NotificationService $notifications,
    ) {}

    public function handle(Appointment $appointment, User $expertUser): Appointment
    {
        $appointment->loadMissing(['expert', 'transaction']);

        abort_unless($appointment->expert?->user_id === $expertUser->id, 403);
        abort_unless(
            in_array(
                $appointment->status,
                [AppointmentStatus::Confirmed, AppointmentStatus::InProgress],
                true,
            ),
            422,
            'Booking ini tidak bisa diselesaikan dari status saat ini.',
        );
        abort_unless(
            $appointment->transaction?->payment_status === PaymentStatus::Paid,
            422,
            'Appointment belum paid.',
        );

        $sessionWindow = AppointmentSessionWindow::for($appointment);

        abort_unless(
            $sessionWindow->serverNow->greaterThanOrEqualTo($sessionWindow->startsAt),
            422,
            'Sesi belum dimulai.',
        );

        DB::transaction(function () use ($appointment, $expertUser): void {
            $appointment->forceFill([
                'status' => AppointmentStatus::Completed,
                'completed_at' => now(),
                'post_session_checked_at' => $appointment->post_session_checked_at ?? now(),
            ])->save();

            $this->notifications->create(
                user: $appointment->user_id,
                type: 'appointment_completed',
                title: 'Sesi selesai',
                message: 'Terima kasih sudah mengikuti sesi. Anda dapat membuka detail booking untuk review dan follow-up.',
                actionUrl: route('user.appointment.show', ['appointment' => $appointment->id], false),
                actionText: 'Lihat Booking',
                data: ['appointment_id' => $appointment->id],
                priority: 'normal',
                icon: 'calendar',
                notifiable: $appointment,
            );

            $this->notifications->create(
                user: $appointment->expert?->user_id,
                type: 'appointment_completed',
                title: 'Sesi selesai',
                message: 'Sesi konsultasi telah selesai dan masuk post-session.',
                actionUrl: route('expert.appointment.show', ['appointment' => $appointment->id], false),
                actionText: 'Lihat Booking',
                data: ['appointment_id' => $appointment->id],
                priority: 'normal',
                icon: 'calendar',
                notifiable: $appointment,
            );

            AppointmentAuditLogger::log(
                appointment: $appointment,
                eventType: AppointmentAuditLogger::MEETING_COMPLETED,
                actor: $expertUser,
                actorRole: 'expert',
            );
        }, 3);

        broadcast(new AppointmentUpdated($appointment, 'completed'));

        return $appointment;
    }
}
