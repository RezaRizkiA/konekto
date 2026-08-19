<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\AppointmentMessage;
use App\Models\Notification;
use Illuminate\Support\Carbon;

final class AppointmentRealtimePayload
{
    /**
     * @return array<string, mixed>
     */
    public static function appointment(Appointment $appointment): array
    {
        $appointment->loadMissing([
            'expert.user:id,name,avatar',
            'consultationPackage:id,name',
            'transaction',
        ]);

        $startTime = $appointment->start_time ? Carbon::parse($appointment->start_time)->format('H:i') : null;
        $endTime = $appointment->end_time ? Carbon::parse($appointment->end_time)->format('H:i') : null;
        $paymentStatus = $appointment->transaction?->payment_status;
        $sessionWindow = AppointmentSessionWindow::for($appointment);
        $paymentIsPaid = $paymentStatus === PaymentStatus::Paid;
        $canJoinMeeting = $sessionWindow->canJoin(
            status: $appointment->status,
            meetingLink: $appointment->meeting_link,
            paymentIsPaid: $paymentIsPaid,
        );
        $showCountdown = $sessionWindow->showCountdown($appointment->status);

        return [
            'id' => $appointment->id,
            'code' => $appointment->bookingCode(),
            'expertName' => $appointment->expert?->user?->name ?? __('appointments.expert_fallback'),
            'expertAvatar' => $appointment->expert?->user?->avatar_url,
            'sessionTitle' => $appointment->consultationPackage?->name ?? $appointment->title,
            'dateLabel' => $appointment->appointment_date?->translatedFormat('d F Y'),
            'timeRange' => trim(($startTime ?? '').' - '.($endTime ?? ''), ' -'),
            'timezoneLabel' => 'GMT+7',
            'meetingLabel' => $appointment->meeting_platform?->label() ?? 'Konekto Video',
            'meetingLink' => $appointment->meeting_link,
            'status' => $appointment->status?->value,
            'statusLabel' => $appointment->status?->label(),
            'paymentStatus' => $paymentStatus?->value,
            'paymentStatusLabel' => $paymentStatus?->label(),
            'startsAt' => $sessionWindow->startsAt->toISOString(),
            'endsAt' => $sessionWindow->endsAt->toISOString(),
            'serverNow' => $sessionWindow->serverNow->toISOString(),
            'canViewBooking' => true,
            'canJoinMeeting' => $canJoinMeeting,
            'joinAvailableAt' => $sessionWindow->joinAvailableAt->toISOString(),
            'showCountdown' => $showCountdown,
            'countdownTarget' => $showCountdown ? $sessionWindow->startsAt->toISOString() : null,
            'urgencyState' => $sessionWindow->urgencyState($appointment->status),
            'expertResponseState' => $sessionWindow->expertResponseState($appointment->status),
            'canOpenSupportCase' => AppointmentActionAvailability::requiresSupportReview($appointment, $sessionWindow),
            'primaryAction' => $canJoinMeeting ? 'join_meeting' : 'view_booking',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function message(AppointmentMessage $message, int $viewerId): array
    {
        $message->loadMissing('user:id,name,avatar');
        $metadata = $message->metadata ?? [];

        return [
            'id' => $message->id,
            'type' => $message->type ?? 'user',
            'body' => $message->body,
            'authorId' => $message->user_id,
            'authorName' => $message->type === 'system'
                ? 'Sistem'
                : ($message->user?->name ?? 'Konekto User'),
            'authorAvatar' => $message->user?->avatar_url,
            'authorRole' => $message->type === 'system'
                ? 'system'
                : ($message->user?->hasRole('expert') ? 'expert' : 'user'),
            'isMine' => $message->user_id === $viewerId,
            'metadata' => $metadata,
            'rescheduleRequest' => $metadata['rescheduleRequest'] ?? null,
            'createdAt' => $message->created_at?->toISOString(),
            'createdAtLabel' => $message->created_at?->diffForHumans(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function notification(Notification $notification): array
    {
        return [
            'id' => $notification->id,
            'type' => $notification->type,
            'title' => $notification->title,
            'message' => $notification->message,
            'actionUrl' => $notification->action_url,
            'actionText' => $notification->action_text,
            'data' => $notification->data,
            'icon' => $notification->icon,
            'priority' => $notification->priority,
            'isRead' => $notification->is_read,
            'createdAt' => $notification->created_at?->toISOString(),
            'createdAtLabel' => $notification->created_at?->diffForHumans(),
        ];
    }
}
