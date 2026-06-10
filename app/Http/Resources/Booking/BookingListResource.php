<?php

declare(strict_types=1);

namespace App\Http\Resources\Booking;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Support\AppointmentActionAvailability;
use App\Support\AppointmentSessionWindow;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class BookingListResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $transaction = $this->resource->relationLoaded('transaction') ? $this->transaction : null;
        $startTime = $this->start_time ? Carbon::parse($this->start_time)->format('H:i') : null;
        $endTime = $this->end_time ? Carbon::parse($this->end_time)->format('H:i') : null;
        $sessionWindow = AppointmentSessionWindow::for($this->resource);
        $paymentIsPaid = $transaction?->payment_status === PaymentStatus::Paid;
        $expertResponseState = $sessionWindow->expertResponseState($this->status);
        $viewer = $request->user();
        $availableActions = AppointmentActionAvailability::availableActions($this->resource, $viewer);
        $requiresSupportReview = AppointmentActionAvailability::requiresSupportReview(
            $this->resource,
            $sessionWindow,
        );

        return [
            'id' => $this->id,
            'code' => 'BK-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT),
            'title' => $this->consultationPackage?->name ?? $this->title,
            'status' => $this->status?->value,
            'statusLabel' => $this->status?->label(),
            'urgencyState' => $sessionWindow->urgencyState($this->status),
            'expertResponseState' => $expertResponseState,
            'requiresSupportReview' => $requiresSupportReview,
            'availableActions' => $availableActions,
            'paymentStatus' => $transaction?->payment_status?->value,
            'paymentStatusLabel' => $transaction?->payment_status?->label(),
            'expert' => [
                'name' => $this->expert?->user?->name,
                'avatar' => $this->expert?->user?->avatar,
                'profession' => $this->expert?->profession,
            ],
            'dateLabel' => $this->appointment_date?->translatedFormat('d F Y'),
            'appointmentDate' => $this->appointment_date?->toDateString(),
            'dateParts' => [
                'day' => $this->appointment_date?->format('d'),
                'month' => $this->appointment_date?->translatedFormat('M'),
                'year' => $this->appointment_date?->format('Y'),
            ],
            'timeRange' => trim(($startTime ?? '').' - '.($endTime ?? ''), ' -'),
            'timezoneLabel' => 'WIB',
            'meetingLink' => $this->meeting_link,
            'canContinuePayment' => $this->status === AppointmentStatus::PendingPayment
                && $transaction?->payment_status?->value === 'pending'
                && $this->payment_expires_at !== null
                && $this->payment_expires_at->isFuture(),
            'canJoinMeeting' => $sessionWindow->canJoin(
                status: $this->status,
                meetingLink: $this->meeting_link,
                paymentIsPaid: $paymentIsPaid,
            ),
            'showUrl' => route('bookings.show', ['appointment' => $this->id], false),
            'checkoutUrl' => route('bookings.checkout', ['appointment' => $this->id], false),
        ];
    }
}
