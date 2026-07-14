<?php

declare(strict_types=1);

namespace App\Http\Resources\Expert;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Support\AppointmentSessionWindow;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ExpertDashboardUpcomingAppointmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $sessionWindow = AppointmentSessionWindow::for($this->resource);
        $paymentIsPaid = $this->transaction?->payment_status === PaymentStatus::Paid;
        $approvedExpertReschedules = (int) ($this->approved_expert_reschedules_count ?? 0);
        $hasActiveRescheduleRequest = (bool) ($this->has_active_reschedule_request ?? false);
        $canProposeReschedule = ! $hasActiveRescheduleRequest
            && $sessionWindow->startsAt->copy()->subDay()->isFuture()
            && $approvedExpertReschedules < 2
            && ! $this->status?->isFinal();

        $isSessionActive = $paymentIsPaid
            && in_array($this->status, [AppointmentStatus::Confirmed, AppointmentStatus::InProgress], true)
            && $sessionWindow->serverNow->greaterThanOrEqualTo($sessionWindow->joinAvailableAt)
            && $sessionWindow->serverNow->lessThanOrEqualTo($sessionWindow->endsAt);

        return [
            'id' => $this->id,
            'code' => $this->resource->bookingCode(),
            'user_name' => $this->user?->name ?? 'User Konekto',
            'user_avatar' => $this->user?->avatar
                ? "/storage/{$this->user->avatar}"
                : null,
            'skill' => $this->skill?->name ?? 'Konsultasi Umum',
            'title' => $this->consultationPackage?->name ?? $this->title,
            'appointment_date' => $this->appointment_date?->translatedFormat('d M Y'),
            'start_time' => $this->start_time
                ? str($this->start_time)->substr(0, 5)->toString()
                : '',
            'end_time' => $this->end_time
                ? str($this->end_time)->substr(0, 5)->toString()
                : '',
            'starts_at' => $sessionWindow->startsAt->toISOString(),
            'ends_at' => $sessionWindow->endsAt->toISOString(),
            'server_now' => $sessionWindow->serverNow->toISOString(),
            'join_available_at' => $sessionWindow->joinAvailableAt->toISOString(),
            'show_countdown' => $sessionWindow->showCountdown($this->status),
            'countdown_target' => $sessionWindow->showCountdown($this->status)
                ? $sessionWindow->startsAt->toISOString()
                : null,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'meeting_link' => $this->meeting_link,
            'meeting_platform' => $this->meeting_platform?->value,
            'meeting_platform_label' => $this->meeting_platform?->label(),
            'is_session_active' => $isSessionActive,
            'can_join_meeting' => $sessionWindow->canJoin(
                $this->status,
                $this->meeting_link,
                $paymentIsPaid,
            ),
            'can_manage_meeting_link' => in_array(
                $this->status,
                [AppointmentStatus::Confirmed, AppointmentStatus::InProgress],
                true,
            ),
            'can_complete' => $paymentIsPaid
                && in_array(
                    $this->status,
                    [AppointmentStatus::Confirmed, AppointmentStatus::InProgress],
                    true,
                )
                && $sessionWindow->serverNow->greaterThanOrEqualTo($sessionWindow->startsAt),
            'can_propose_reschedule' => $canProposeReschedule,
            'reschedule_disabled_reason' => $this->rescheduleDisabledReason(
                $hasActiveRescheduleRequest,
                $approvedExpertReschedules,
                $sessionWindow,
            ),
            'detail_url' => route('bookings.show', ['appointment' => $this->id], false),
            'chat_url' => route('bookings.show', ['appointment' => $this->id], false).'#appointment-chat',
        ];
    }

    private function rescheduleDisabledReason(
        bool $hasActiveRequest,
        int $approvedExpertReschedules,
        AppointmentSessionWindow $sessionWindow,
    ): ?string {
        if ($hasActiveRequest) {
            return 'Request reschedule aktif sedang diproses.';
        }

        if ($approvedExpertReschedules >= 2) {
            return 'Kuota reschedule expert sudah habis.';
        }

        if ($this->status?->isFinal()) {
            return 'Booking final tidak bisa di-reschedule.';
        }

        if (! $sessionWindow->startsAt->copy()->subDay()->isFuture()) {
            return 'Proposal reschedule hanya tersedia maksimal H-24 sebelum sesi. Gunakan chat untuk koordinasi jadwal.';
        }

        return null;
    }
}
