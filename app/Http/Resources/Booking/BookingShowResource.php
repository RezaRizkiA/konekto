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

final class BookingShowResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $price = (float) $this->price;
        $transaction = $this->resource->relationLoaded('transaction') ? $this->transaction : null;
        $platformFee = $transaction ? (float) $transaction->platform_fee_amount : 0.0;
        $paymentGatewayFee = $transaction ? (float) $transaction->payment_gateway_fee : 0.0;
        $serviceFee = $platformFee + $paymentGatewayFee;
        $totalPayment = $transaction ? (float) $transaction->amount : $price + $serviceFee;
        $startTime = $this->start_time ? Carbon::parse($this->start_time)->format('H:i') : null;
        $endTime = $this->end_time ? Carbon::parse($this->end_time)->format('H:i') : null;
        $canContinuePayment = $this->status === AppointmentStatus::PendingPayment
            && $transaction?->payment_status === PaymentStatus::Pending
            && $this->payment_expires_at !== null
            && $this->payment_expires_at->isFuture();
        $paymentIsPaid = $transaction?->payment_status === PaymentStatus::Paid;
        $sessionWindow = AppointmentSessionWindow::for($this->resource);
        $viewer = $request->user();
        $availableActions = AppointmentActionAvailability::availableActions($this->resource, $viewer);
        $requiresSupportReview = AppointmentActionAvailability::requiresSupportReview(
            $this->resource,
            $sessionWindow,
        );
        $canJoinMeeting = $sessionWindow->canJoin(
            status: $this->status,
            meetingLink: $this->meeting_link,
            paymentIsPaid: $paymentIsPaid,
        );
        $showCountdown = $sessionWindow->showCountdown($this->status);

        return [
            'id' => $this->id,
            'code' => 'BK-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT),
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status?->value,
            'statusLabel' => $this->status?->label(),
            'type' => $this->type?->value,
            'paymentExpiresAt' => $this->payment_expires_at?->toISOString(),
            'canRetryPayment' => $canContinuePayment,
            'canContinuePayment' => $canContinuePayment,
            'canJoinMeeting' => $canJoinMeeting,
            'canReschedule' => in_array(AppointmentActionAvailability::REQUEST_RESCHEDULE, $availableActions, true),
            'startsAt' => $sessionWindow->startsAt->toISOString(),
            'endsAt' => $sessionWindow->endsAt->toISOString(),
            'serverNow' => $sessionWindow->serverNow->toISOString(),
            'joinAvailableAt' => $sessionWindow->joinAvailableAt->toISOString(),
            'showCountdown' => $showCountdown,
            'countdownTarget' => $showCountdown ? $sessionWindow->startsAt->toISOString() : null,
            'urgencyState' => $sessionWindow->urgencyState($this->status),
            'expertResponseState' => $sessionWindow->expertResponseState($this->status),
            'requiresSupportReview' => $requiresSupportReview,
            'availableActions' => $availableActions,
            'preparationProgress' => [
                'completed' => $this->meeting_link ? 2 : 1,
                'total' => 4,
            ],
            'appointmentDate' => $this->appointment_date?->format('Y-m-d'),
            'formattedDate' => $this->appointment_date?->translatedFormat('l, d F Y'),
            'startTime' => $this->start_time,
            'endTime' => $this->end_time,
            'timeStr' => trim(($startTime ?? '').' - '.($endTime ?? ''), ' -').' WIB',
            'durationMinutes' => $this->duration_minutes,
            'durationLabel' => $this->duration_minutes >= 60
              ? ((int) ($this->duration_minutes / 60)).' Jam'
              : $this->duration_minutes.' Menit',
            'price' => $price,
            'formattedPrice' => 'Rp '.number_format($price, 0, ',', '.'),
            'platformFee' => $platformFee,
            'formattedPlatformFee' => 'Rp '.number_format($platformFee, 0, ',', '.'),
            'paymentGatewayFee' => $paymentGatewayFee,
            'formattedPaymentGatewayFee' => 'Rp '.number_format($paymentGatewayFee, 0, ',', '.'),
            'serviceFee' => $serviceFee,
            'formattedServiceFee' => 'Rp '.number_format($serviceFee, 0, ',', '.'),
            'totalPayment' => $totalPayment,
            'formattedTotalPayment' => 'Rp '.number_format($totalPayment, 0, ',', '.'),
            'currency' => $this->currency,
            'notes' => $this->notes,
            'meetingLink' => $this->meeting_link,
            'meetingPlatform' => $this->meeting_platform,
            'meetingPlatformLabel' => $this->meeting_platform?->label(),
            'packageName' => $this->consultationPackage?->name ?? $this->title,
            'package' => $this->consultationPackage ? [
                'id' => $this->consultationPackage->id,
                'name' => $this->consultationPackage->name,
                'key' => $this->consultationPackage->key,
                'difficultyLevel' => $this->consultationPackage->difficulty_level?->value,
            ] : null,
            'expert' => [
                'id' => $this->expert?->id,
                'slug' => $this->expert?->slug,
                'name' => $this->expert?->user?->name,
                'avatar' => $this->expert?->user?->avatar,
                'profession' => $this->expert?->profession,
                'rating' => (float) ($this->expert?->rating ?? 0),
                'totalReviews' => (int) ($this->expert?->total_reviews ?? 0),
                'yearsOfExperience' => (int) ($this->expert?->years_of_experience ?? 0),
                'isTrusted' => (bool) ($this->expert?->is_trusted ?? false),
            ],
            'transaction' => $transaction ? [
                'id' => $transaction->id,
                'amount' => (float) $transaction->amount,
                'formattedAmount' => 'Rp '.number_format((float) $transaction->amount, 0, ',', '.'),
                'platformFeeAmount' => (float) $transaction->platform_fee_amount,
                'paymentGatewayFee' => (float) $transaction->payment_gateway_fee,
                'formattedPaymentGatewayFee' => 'Rp '.number_format((float) $transaction->payment_gateway_fee, 0, ',', '.'),
                'expertEarning' => (float) $transaction->expert_earning,
                'formattedExpertEarning' => 'Rp '.number_format((float) $transaction->expert_earning, 0, ',', '.'),
                'paymentMethod' => $transaction->payment_method?->value,
                'paymentMethodLabel' => $transaction->payment_method?->label(),
                'paymentStatus' => $transaction->payment_status?->value,
                'paymentStatusLabel' => $transaction->payment_status?->label(),
                'paymentGateway' => $transaction->payment_gateway,
                'paymentUrl' => $transaction->payment_url,
                'instructions' => $transaction->metadata['instructions'] ?? null,
                'bank' => $transaction->metadata['bank'] ?? null,
            ] : null,
            'supportCase' => $this->latestSupportCase ? [
                'id' => $this->latestSupportCase->id,
                'type' => $this->latestSupportCase->type,
                'status' => $this->latestSupportCase->status,
                'subject' => $this->latestSupportCase->subject,
                'description' => $this->latestSupportCase->description,
                'createdAtLabel' => $this->latestSupportCase->created_at?->diffForHumans(),
            ] : null,
            'refundRequests' => $this->refundRequests->map(fn ($refundRequest): array => [
                'id' => $refundRequest->id,
                'reason' => $refundRequest->reason,
                'status' => $refundRequest->status,
                'amount' => $refundRequest->amount === null ? null : (float) $refundRequest->amount,
                'createdAtLabel' => $refundRequest->created_at?->diffForHumans(),
            ])->values(),
            'rescheduleRequests' => $this->rescheduleRequests->map(fn ($rescheduleRequest): array => [
                'id' => $rescheduleRequest->id,
                'reason' => $rescheduleRequest->reason,
                'status' => $rescheduleRequest->status,
                'requestedAppointmentDate' => $rescheduleRequest->requested_appointment_date?->toDateString(),
                'requestedStartTime' => $rescheduleRequest->requested_start_time,
                'requestedEndTime' => $rescheduleRequest->requested_end_time,
                'createdAtLabel' => $rescheduleRequest->created_at?->diffForHumans(),
            ])->values(),
            'user' => [
                'id' => $this->user?->id,
                'name' => $this->user?->name,
                'avatar' => $this->user?->avatar,
            ],
        ];
    }
}
