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
use Illuminate\Support\Facades\DB;

final readonly class RejectAppointmentByExpertAction
{
    public function __construct(
        private NotificationService $notifications,
        private CreateAppointmentSupportCaseAction $supportCases,
    ) {}

    public function handle(Appointment $appointment, User $expertUser, string $reason): Appointment
    {
        abort_unless($appointment->expert?->user_id === $expertUser->id, 403);
        abort_unless($appointment->status === AppointmentStatus::PendingExpert, 422, 'Appointment tidak bisa ditolak.');
        abort_unless(
            $appointment->transaction()->where('payment_status', PaymentStatus::Paid)->exists(),
            422,
            'Appointment belum paid.',
        );

        return DB::transaction(function () use ($appointment, $expertUser, $reason): Appointment {
            $appointment->forceFill([
                'status' => AppointmentStatus::Rejected,
                'expert_responded_at' => now(),
                'expert_rejection_reason' => $reason,
                'support_escalated_at' => $appointment->support_escalated_at ?? now(),
            ])->save();

            $supportCase = $this->supportCases->handle(
                appointment: $appointment,
                type: 'expert_rejected',
                openedBy: $expertUser,
                description: $reason,
            );

            $this->notifications->create(
                user: $appointment->user_id,
                type: 'appointment_rejected',
                title: 'Expert menolak booking',
                message: 'Booking ditolak expert. Tim support akan membantu opsi refund atau reschedule.',
                actionUrl: route('user.appointment.show', ['appointment' => $appointment->id], false).'#support-workflow',
                actionText: 'Lihat Penanganan',
                data: [
                    'appointment_id' => $appointment->id,
                    'support_case_id' => $supportCase->id,
                ],
                priority: 'urgent',
                icon: 'alert-triangle',
                notifiable: $appointment,
            );

            broadcast(new AppointmentUpdated($appointment, 'expert_rejected'));

            AppointmentAuditLogger::log(
                appointment: $appointment,
                eventType: AppointmentAuditLogger::EXPERT_REJECTED,
                actor: $expertUser,
                actorRole: 'expert',
                metadata: ['reason' => $reason],
            );

            return $appointment;
        });
    }
}
