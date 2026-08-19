<?php

declare(strict_types=1);

namespace App\Actions\Bookings;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Events\AppointmentEscalated;
use App\Events\AppointmentReminderTriggered;
use App\Events\AppointmentUpdated;
use App\Models\Appointment;
use App\Services\Notifications\NotificationService;
use App\Support\AppointmentAuditLogger;
use App\Support\AppointmentSessionWindow;
use Illuminate\Support\Carbon;

final readonly class ProcessSessionLifecycleAction
{
    public function __construct(
        private NotificationService $notifications,
        private CreateAppointmentSupportCaseAction $supportCases,
    ) {}

    /**
     * @return array<string, int>
     */
    public function handle(?Carbon $now = null): array
    {
        $now ??= now();
        $stats = [
            'expert_payment_notified' => 0,
            'expert_h24_notified' => 0,
            'expert_h1_notified' => 0,
            'user_h15_notified' => 0,
            'meeting_opened_notified' => 0,
            'support_escalated' => 0,
            'post_session_checked' => 0,
        ];

        Appointment::query()
            ->with(['expert.user:id,name', 'transaction'])
            ->whereHas('transaction', fn ($query) => $query->where('payment_status', PaymentStatus::Paid))
            ->whereIn('status', [
                AppointmentStatus::PendingExpert,
                AppointmentStatus::Confirmed,
                AppointmentStatus::InProgress,
            ])
            ->whereDate('appointment_date', '>=', $now->copy()->subDay()->toDateString())
            ->chunkById(100, function ($appointments) use ($now, &$stats): void {
                foreach ($appointments as $appointment) {
                    $this->processAppointment($appointment, $now, $stats);
                }
            });

        return $stats;
    }

    /**
     * @param  array<string, int>  $stats
     */
    private function processAppointment(Appointment $appointment, Carbon $now, array &$stats): void
    {
        $sessionWindow = AppointmentSessionWindow::for($appointment, $now);

        if ($appointment->status === AppointmentStatus::PendingExpert) {
            $this->processPendingExpert($appointment, $sessionWindow, $stats);

            return;
        }

        $this->processConfirmedSession($appointment, $sessionWindow, $stats);
    }

    /**
     * @param  array<string, int>  $stats
     */
    private function processPendingExpert(Appointment $appointment, AppointmentSessionWindow $sessionWindow, array &$stats): void
    {
        if ($appointment->expert_payment_notified_at === null) {
            $appointment->forceFill(['expert_payment_notified_at' => now()])->save();

            $this->notifyExpert(
                appointment: $appointment,
                type: 'new_paid_appointment',
                title: 'Booking baru menunggu konfirmasi',
                message: 'User sudah membayar sesi. Mohon konfirmasi jadwal konsultasi.',
                priority: 'high',
            );
            broadcast(new AppointmentUpdated($appointment, 'expert_payment_notified'));
            $stats['expert_payment_notified']++;
        }

        if (
            $appointment->expert_h24_notified_at === null
            && $sessionWindow->serverNow->betweenIncluded($sessionWindow->startsAt->copy()->subDay(), $sessionWindow->startsAt)
        ) {
            $appointment->forceFill(['expert_h24_notified_at' => now()])->save();

            $this->notifyExpert(
                appointment: $appointment,
                type: 'expert_confirmation_h24',
                title: 'Booking H-24 belum dikonfirmasi',
                message: 'Ada booking paid yang perlu dikonfirmasi sebelum sesi dimulai.',
                priority: 'high',
            );
            broadcast(new AppointmentReminderTriggered($appointment, 'expert_h24'));
            $stats['expert_h24_notified']++;
        }

        if (
            $appointment->expert_h1_notified_at === null
            && $sessionWindow->serverNow->betweenIncluded($sessionWindow->startsAt->copy()->subHour(), $sessionWindow->startsAt)
        ) {
            $appointment->forceFill(['expert_h1_notified_at' => now()])->save();

            $this->notifyExpert(
                appointment: $appointment,
                type: 'expert_confirmation_h1',
                title: 'Booking H-1 belum dikonfirmasi',
                message: 'Booking paid ini sudah mendekati waktu sesi dan perlu respons segera.',
                priority: 'urgent',
            );
            $this->notifyUser(
                appointment: $appointment,
                type: 'expert_confirmation_delayed',
                title: 'Konfirmasi expert belum masuk',
                message: 'Expert belum mengonfirmasi sampai H-1. Chat expert atau hubungi support jika perlu.',
                priority: 'high',
            );
            $this->supportCases->handle(
                appointment: $appointment,
                type: 'expert_no_response',
                description: 'Booking paid belum dikonfirmasi expert sampai H-1.',
            );
            broadcast(new AppointmentReminderTriggered($appointment, 'expert_h1'));
            $stats['expert_h1_notified']++;
        }

        if (
            $appointment->support_escalated_at === null
            && $sessionWindow->serverNow->greaterThanOrEqualTo($sessionWindow->startsAt)
        ) {
            $appointment->forceFill(['support_escalated_at' => now()])->save();

            $this->notifyUser(
                appointment: $appointment,
                type: 'appointment_support_escalated',
                title: 'Booking butuh eskalasi support',
                message: 'Waktu sesi sudah tiba tanpa konfirmasi expert. Tim support perlu menindaklanjuti.',
                priority: 'urgent',
            );
            $this->supportCases->handle(
                appointment: $appointment,
                type: 'expert_no_response',
                description: 'Waktu sesi sudah tiba tanpa konfirmasi expert.',
            );
            broadcast(new AppointmentEscalated($appointment));
            $stats['support_escalated']++;
        }
    }

    /**
     * @param  array<string, int>  $stats
     */
    private function processConfirmedSession(Appointment $appointment, AppointmentSessionWindow $sessionWindow, array &$stats): void
    {
        if (
            $appointment->user_h15_notified_at === null
            && $sessionWindow->serverNow->betweenIncluded($sessionWindow->countdownAvailableAt, $sessionWindow->startsAt)
        ) {
            $appointment->forceFill(['user_h15_notified_at' => now()])->save();

            $this->notifyUser(
                appointment: $appointment,
                type: 'appointment_h15_reminder',
                title: 'Sesi dimulai 15 menit lagi',
                message: 'Siapkan brief dan dokumen pendukung sebelum konsultasi dimulai.',
                priority: 'high',
            );
            broadcast(new AppointmentReminderTriggered($appointment, 'user_h15'));
            $stats['user_h15_notified']++;
        }

        if (
            $appointment->meeting_opened_notified_at === null
            && $sessionWindow->serverNow->betweenIncluded($sessionWindow->joinAvailableAt, $sessionWindow->endsAt)
        ) {
            $appointment->forceFill(['meeting_opened_notified_at' => now()])->save();

            $this->notifyUser(
                appointment: $appointment,
                type: 'meeting_opened',
                title: 'Meeting sudah bisa diikuti',
                message: 'Tombol Join Meeting sudah aktif untuk sesi Anda.',
                priority: 'high',
            );
            broadcast(new AppointmentReminderTriggered($appointment, 'meeting_h5'));

            AppointmentAuditLogger::log(
                appointment: $appointment,
                eventType: AppointmentAuditLogger::MEETING_STARTED,
                actorRole: 'system',
            );

            $stats['meeting_opened_notified']++;
        }

        if (
            $appointment->post_session_checked_at === null
            && $sessionWindow->serverNow->greaterThan($sessionWindow->endsAt)
        ) {
            $appointment->forceFill([
                'status' => AppointmentStatus::Completed,
                'completed_at' => now(),
                'post_session_checked_at' => now(),
            ])->save();

            $this->notifyUser(
                appointment: $appointment,
                type: 'appointment_completed',
                title: 'Sesi selesai',
                message: 'Terima kasih sudah mengikuti sesi. Anda dapat membuka detail booking untuk review dan follow-up.',
                priority: 'normal',
            );
            $this->notifyExpert(
                appointment: $appointment,
                type: 'appointment_completed',
                title: 'Sesi selesai',
                message: 'Sesi konsultasi telah selesai dan masuk post-session.',
                priority: 'normal',
            );
            broadcast(new AppointmentUpdated($appointment, 'completed'));

            AppointmentAuditLogger::log(
                appointment: $appointment,
                eventType: AppointmentAuditLogger::MEETING_COMPLETED,
                actorRole: 'system',
            );

            $stats['post_session_checked']++;
        }
    }

    private function notifyUser(Appointment $appointment, string $type, string $title, string $message, string $priority): void
    {
        $this->notifications->create(
            user: $appointment->user_id,
            type: $type,
            title: $title,
            message: $message,
            actionUrl: route('user.appointment.show', ['appointment' => $appointment->id], false),
            actionText: 'Lihat Booking',
            data: ['appointment_id' => $appointment->id],
            priority: $priority,
            icon: 'calendar',
            notifiable: $appointment,
        );
    }

    private function notifyExpert(Appointment $appointment, string $type, string $title, string $message, string $priority): void
    {
        if ($appointment->expert?->user_id === null) {
            return;
        }

        $this->notifications->create(
            user: $appointment->expert->user_id,
            type: $type,
            title: $title,
            message: $message,
            actionUrl: route('expert.dashboard', absolute: false),
            actionText: 'Buka Dashboard',
            data: ['appointment_id' => $appointment->id],
            priority: $priority,
            icon: 'calendar-check',
            notifiable: $appointment,
        );
    }
}
