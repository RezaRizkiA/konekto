<?php

declare(strict_types=1);

namespace App\Actions\Bookings;

use App\Events\SupportCaseUpdated;
use App\Models\Appointment;
use App\Models\AppointmentSupportCase;
use App\Models\User;
use App\Services\Notifications\NotificationService;
use App\Support\AppointmentAuditLogger;
use App\Support\AppointmentWorkflowStatus;

final readonly class CreateAppointmentSupportCaseAction
{
    public function __construct(
        private NotificationService $notifications,
    ) {}

    public function handle(
        Appointment $appointment,
        string $type,
        ?User $openedBy = null,
        ?string $subject = null,
        ?string $description = null,
        ?string $category = null,
    ): AppointmentSupportCase {
        $supportCase = AppointmentSupportCase::query()->firstOrCreate(
            [
                'appointment_id' => $appointment->id,
                'type' => $type,
                'status' => 'open',
            ],
            [
                'user_id' => $appointment->user_id,
                'expert_id' => $appointment->expert_id,
                'category' => $category,
                'subject' => $subject ?? $this->defaultSubject($type, $category),
                'description' => $description,
                'opened_by_user_id' => $openedBy?->id,
            ],
        );

        $appointment->loadMissing('expert.user');

        if ($supportCase->wasRecentlyCreated) {
            AppointmentAuditLogger::log(
                appointment: $appointment,
                eventType: AppointmentAuditLogger::SUPPORT_OPENED,
                actor: $openedBy,
                metadata: [
                    'type' => $type,
                    'category' => $category,
                    'support_case_id' => $supportCase->id,
                ],
            );

            $this->notifications->create(
                user: $appointment->user_id,
                type: 'support_case_opened',
                title: 'Support case dibuka',
                message: 'Tim support akan membantu menindaklanjuti booking ini.',
                actionUrl: route('user.appointment.show', ['appointment' => $appointment->id], false).'#support-workflow',
                actionText: 'Lihat Support',
                data: [
                    'appointment_id' => $appointment->id,
                    'support_case_id' => $supportCase->id,
                    'support_case_type' => $type,
                ],
                priority: in_array($type, ['expert_no_response', 'expert_rejected'], true) ? 'urgent' : 'high',
                icon: 'headphones',
                notifiable: $supportCase,
            );

            if ($appointment->expert?->user_id !== null) {
                $this->notifications->create(
                    user: $appointment->expert->user_id,
                    type: 'support_case_opened',
                    title: 'Support case booking dibuka',
                    message: 'Ada support case terkait booking Anda. Tim support dapat meminta klarifikasi lanjutan.',
                    actionUrl: route('expert.dashboard', absolute: false),
                    actionText: 'Buka Dashboard',
                    data: [
                        'appointment_id' => $appointment->id,
                        'support_case_id' => $supportCase->id,
                        'support_case_type' => $type,
                    ],
                    priority: 'high',
                    icon: 'headphones',
                    notifiable: $supportCase,
                );
            }
        }

        broadcast(new SupportCaseUpdated($supportCase, $supportCase->wasRecentlyCreated ? 'created' : 'already_open'));

        return $supportCase;
    }

    private function defaultSubject(string $type, ?string $category): string
    {
        return match ($type) {
            'expert_no_response' => 'Expert belum merespons booking',
            'expert_rejected' => 'Expert menolak booking',
            'reschedule_request' => 'Permintaan reschedule sesi',
            'refund_request' => 'Permintaan refund booking',
            default => $category === null
                ? 'Bantuan untuk booking'
                : 'Bantuan booking: '.AppointmentWorkflowStatus::supportCategoryLabel($category),
        };
    }
}
