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

final readonly class ApproveAppointmentByExpertAction
{
    public function __construct(
        private NotificationService $notifications,
    ) {}

    public function handle(Appointment $appointment, User $expertUser): Appointment
    {
        abort_unless($appointment->expert?->user_id === $expertUser->id, 403);

        if ($appointment->status === AppointmentStatus::Confirmed) {
            return $appointment;
        }

        abort_unless($appointment->status === AppointmentStatus::PendingExpert, 422, 'Appointment tidak bisa dikonfirmasi.');
        abort_unless(
            AppointmentSessionWindow::for($appointment)->startsAt->isFuture(),
            422,
            'Jadwal booking sudah lewat. Koordinasikan jadwal baru melalui chat sebelum booking dikonfirmasi.',
        );
        abort_unless(
            $appointment->transaction()->where('payment_status', PaymentStatus::Paid)->exists(),
            422,
            'Appointment belum paid.',
        );

        $confirmedAppointment = DB::transaction(function () use ($appointment): Appointment {
            $appointment->forceFill([
                'status' => AppointmentStatus::Confirmed,
                'expert_responded_at' => now(),
            ])->save();

            $this->notifications->create(
                user: $appointment->user_id,
                type: 'appointment_confirmed',
                title: 'Booking dikonfirmasi expert',
                message: 'Expert sudah mengonfirmasi sesi Anda. Link meeting akan tersedia setelah expert menambahkannya.',
                actionUrl: route('user.appointment.show', ['appointment' => $appointment->id], false),
                actionText: 'Lihat Booking',
                data: ['appointment_id' => $appointment->id],
                priority: 'high',
                icon: 'calendar-check',
                notifiable: $appointment,
            );

            broadcast(new AppointmentUpdated($appointment, 'expert_approved'));

            AppointmentAuditLogger::log(
                appointment: $appointment,
                eventType: AppointmentAuditLogger::EXPERT_CONFIRMED,
                actor: $appointment->expert?->user,
                actorRole: 'expert',
            );

            return $appointment;
        });

        // Sync to Google Calendar (after DB commit so data is persisted)
        try {
            app(\App\Services\GoogleCalendarService::class)->syncAppointment($confirmedAppointment);
        } catch (\Throwable $e) {
            report($e);
        }

        return $confirmedAppointment;
    }
}
