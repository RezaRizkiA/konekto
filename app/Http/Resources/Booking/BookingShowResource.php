<?php

declare(strict_types=1);

namespace App\Http\Resources\Booking;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Support\AppointmentActionAvailability;
use App\Support\AppointmentAuditLogger;
use App\Support\AppointmentPreparationStatus;
use App\Support\AppointmentSessionWindow;
use App\Support\AppointmentWorkflowPayload;
use App\Support\AppointmentWorkflowStatus;
use App\Support\RichTextSanitizer;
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
            && in_array($transaction?->payment_status, [
                PaymentStatus::Pending,
                PaymentStatus::Failed,
            ], true)
            && $this->payment_expires_at !== null
            && $this->payment_expires_at->isFuture();
        $paymentIsPaid = $transaction?->payment_status === PaymentStatus::Paid;
        $sessionWindow = AppointmentSessionWindow::for($this->resource);
        $viewer = $request->user();
        $viewerRole = $this->viewerRole($request);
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
        $preparation = $this->resource->relationLoaded('preparation') ? $this->preparation : null;
        $preparationDocuments = $preparation?->relationLoaded('documents')
            ? $preparation->documents
            : collect();
        $preparationProgress = AppointmentPreparationStatus::progress($this->resource);
        $preparationIsSubmitted = $preparation?->submitted_at !== null;
        $activeWorkflow = $this->activeWorkflow();
        $userReschedulesUsed = AppointmentWorkflowPayload::reschedulesUsed($this->resource, 'user');
        $expertReschedulesUsed = AppointmentWorkflowPayload::reschedulesUsed($this->resource, 'expert');

        return [
            'id' => $this->id,
            'code' => $this->resource->bookingCode(),
            'viewerRole' => $viewerRole,
            'title' => $this->package_snapshot['name'] ?? ($this->consultationPackage?->name ?? $this->title),
            'description' => $this->description,
            'status' => $this->status?->value,
            'statusLabel' => $this->status?->label(),
            'type' => $this->type?->value,
            'paymentExpiresAt' => $this->payment_expires_at?->toISOString(),
            'canRetryPayment' => $viewerRole === 'user' && $canContinuePayment,
            'canContinuePayment' => $viewerRole === 'user' && $canContinuePayment,
            'canViewPaymentActions' => $viewerRole === 'user',
            'canJoinMeeting' => $canJoinMeeting,
            'canReschedule' => AppointmentActionAvailability::actionIsAvailable(
                $availableActions,
                AppointmentActionAvailability::REQUEST_RESCHEDULE,
            ),
            'startsAt' => $sessionWindow->startsAt->toISOString(),
            'endsAt' => $sessionWindow->endsAt->toISOString(),
            'serverNow' => $sessionWindow->serverNow->toISOString(),
            'joinAvailableAt' => $sessionWindow->joinAvailableAt->toISOString(),
            'showCountdown' => $showCountdown,
            'countdownTarget' => $showCountdown ? $sessionWindow->startsAt->toISOString() : null,
            'urgencyState' => $sessionWindow->urgencyState($this->status),
            'expertResponseState' => $sessionWindow->expertResponseState($this->status),
            'requiresSupportReview' => $requiresSupportReview,
            'activeWorkflow' => $activeWorkflow,
            'availableActions' => $availableActions,
            'userReschedulesUsed' => $userReschedulesUsed,
            'expertReschedulesUsed' => $expertReschedulesUsed,
            'maxReschedulesPerRole' => AppointmentWorkflowPayload::MAX_RESCHEDULE_REQUESTS_PER_ROLE,
            'reschedulePolicy' => AppointmentWorkflowPayload::reschedulePolicy(
                $this->resource,
                $viewerRole === 'expert' ? 'expert' : 'user',
            ),
            'preparationProgress' => $preparationProgress,
            'canEditPreparation' => $viewer?->id === $this->user_id && $paymentIsPaid && ! $preparationIsSubmitted && ! $this->status?->isFinal(),
            'canManageMeetingLink' => AppointmentActionAvailability::actionIsAvailable(
                $availableActions,
                AppointmentActionAvailability::MANAGE_MEETING_LINK,
            ),
            'canCompleteSession' => AppointmentActionAvailability::actionIsAvailable(
                $availableActions,
                AppointmentActionAvailability::COMPLETE_SESSION,
            ),
            'canProposeReschedule' => AppointmentActionAvailability::actionIsAvailable(
                $availableActions,
                AppointmentActionAvailability::PROPOSE_RESCHEDULE,
            ),
            'canDecideReschedule' => AppointmentActionAvailability::actionIsAvailable(
                $availableActions,
                AppointmentActionAvailability::DECIDE_RESCHEDULE,
            ),
            'canUseSupportAssistant' => $viewerRole === 'user' && AppointmentActionAvailability::actionIsAvailable(
                $availableActions,
                AppointmentActionAvailability::CONTACT_SUPPORT,
            ),
            'canRequestRefund' => AppointmentActionAvailability::actionIsAvailable(
                $availableActions,
                AppointmentActionAvailability::REQUEST_REFUND,
            ),
            'canAdminReviewWorkflow' => AppointmentActionAvailability::actionIsAvailable(
                $availableActions,
                AppointmentActionAvailability::ADMIN_REVIEW_WORKFLOW,
            ),
            'canApproveBooking' => AppointmentActionAvailability::actionIsAvailable(
                $availableActions,
                AppointmentActionAvailability::APPROVE_BOOKING,
            ),
            'canRejectBooking' => AppointmentActionAvailability::actionIsAvailable(
                $availableActions,
                AppointmentActionAvailability::REJECT_BOOKING,
            ),
            'canManageOutcome' => $viewer?->id === $this->expert?->user_id && $this->status === AppointmentStatus::Completed,
            'canManageDeliverables' => $this->status === AppointmentStatus::Completed
                && (
                    $viewer?->hasRole('admin')
                    || $viewer?->hasRole('operations_admin')
                    || $viewer?->id === $this->expert?->user_id
                ),
            'canSubmitReview' => $viewer?->id === $this->user_id && $this->status === AppointmentStatus::Completed,
            'preparation' => [
                'id' => $preparation?->id,
                'brief' => RichTextSanitizer::clean($preparation?->brief ?? $this->description),
                'goals' => RichTextSanitizer::clean($preparation?->goals),
                'context' => RichTextSanitizer::clean($preparation?->context),
                'questionsForExpert' => RichTextSanitizer::clean($preparation?->questions_for_expert),
                'constraints' => RichTextSanitizer::clean($preparation?->constraints),
                'checklist' => AppointmentPreparationStatus::checklistItems($preparation),
                'submittedAt' => $preparation?->submitted_at?->toISOString(),
                'submittedAtLabel' => $preparation?->submitted_at?->diffForHumans(),
                'updatedAtLabel' => $preparation?->updated_at?->diffForHumans(),
                'documents' => $preparationDocuments->map(fn ($document): array => [
                    'id' => $document->id,
                    'name' => $document->original_name,
                    'mimeType' => $document->mime_type,
                    'sizeBytes' => $document->size_bytes,
                    'sizeLabel' => $this->formatBytes((int) $document->size_bytes),
                    'downloadUrl' => route('bookings.preparation-documents.download', [
                        'appointment' => $this->id,
                        'document' => $document->id,
                    ], false),
                    'createdAtLabel' => $document->created_at?->diffForHumans(),
                ])->values(),
            ],
            'preConsultationAnswers' => $this->pre_consultation_answers,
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
            'packageName' => $this->package_snapshot['name'] ?? ($this->consultationPackage?->name ?? $this->title),
            'package' => $this->package_snapshot ? [
                'id' => $this->package_snapshot['id'] ?? null,
                'name' => $this->package_snapshot['name'] ?? null,
                'tier' => $this->package_snapshot['tier'] ?? null,
                'tierLabel' => match($this->package_snapshot['tier'] ?? '') {
                    'basic' => 'Basic',
                    'standard' => 'Standard',
                    'advanced' => 'Advanced',
                    'custom' => 'Custom',
                    default => ucfirst($this->package_snapshot['tier'] ?? '')
                },
                'price' => (float) ($this->package_snapshot['price'] ?? 0),
                'durationMinutes' => (int) ($this->package_snapshot['duration_minutes'] ?? 0),
                'features' => $this->package_snapshot['features'] ?? [],
                'revisionsCount' => (int) ($this->package_snapshot['revisions_count'] ?? 0),
                'deliverables' => $this->package_snapshot['deliverables'] ?? [],
                'followUpDays' => (int) ($this->package_snapshot['follow_up_days'] ?? 0),
            ] : ($this->consultationPackage ? [
                'id' => $this->consultationPackage->id,
                'name' => $this->consultationPackage->name,
                'tier' => $this->consultationPackage->tier?->value,
                'tierLabel' => $this->consultationPackage->tier?->label(),
                'price' => (float) $this->consultationPackage->price,
                'durationMinutes' => (int) $this->consultationPackage->duration_minutes,
                'features' => $this->consultationPackage->features ?? [],
                'revisionsCount' => (int) $this->consultationPackage->revisions_count,
                'deliverables' => $this->consultationPackage->deliverables ?? [],
                'followUpDays' => (int) $this->consultationPackage->follow_up_days,
            ] : null),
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
                'category' => $this->latestSupportCase->category,
                'categoryLabel' => AppointmentWorkflowStatus::supportCategoryLabel($this->latestSupportCase->category),
                'status' => $this->latestSupportCase->status,
                'statusLabel' => AppointmentWorkflowStatus::label($this->latestSupportCase->status),
                'subject' => $this->latestSupportCase->subject,
                'description' => $this->latestSupportCase->description,
                'createdAtLabel' => $this->latestSupportCase->created_at?->diffForHumans(),
            ] : null,
            'refundRequests' => $this->refundRequests->map(fn ($refundRequest): array => [
                'id' => $refundRequest->id,
                'reason' => $refundRequest->reason,
                'status' => $refundRequest->status,
                'statusLabel' => AppointmentWorkflowStatus::label($refundRequest->status),
                'waitingOn' => $refundRequest->waiting_on,
                'waitingOnLabel' => AppointmentWorkflowStatus::waitingOnLabel($refundRequest->waiting_on),
                'amount' => $refundRequest->amount === null ? null : (float) $refundRequest->amount,
                'gatewayStatus' => $refundRequest->gateway_status,
                'gatewayError' => $refundRequest->gateway_error,
                'bankConfirmedAtLabel' => $refundRequest->bank_confirmed_at?->diffForHumans(),
                'canRetryGateway' => in_array($refundRequest->status, ['processing_gateway', 'failed_gateway'], true),
                'createdAtLabel' => $refundRequest->created_at?->diffForHumans(),
            ])->values(),
            'rescheduleRequests' => $this->rescheduleRequests
                ->map(fn ($rescheduleRequest): array => AppointmentWorkflowPayload::rescheduleRequest($rescheduleRequest))
                ->values(),
            'user' => [
                'id' => $this->user?->id,
                'name' => $this->user?->name,
                'avatar' => $this->user?->avatar,
            ],
            'outcome' => $this->buildOutcome(),
            'sessionArtifacts' => $this->buildSessionArtifacts(),
            'deliverables' => $this->buildDeliverables(),
            'activityTimeline' => $this->buildActivityTimeline(),
        ];
    }

    private function viewerRole(Request $request): string
    {
        $viewer = $request->user();

        if ($viewer?->hasRole('admin') || $viewer?->hasRole('operations_admin')) {
            return 'admin';
        }

        if ($viewer?->id === $this->expert?->user_id) {
            return 'expert';
        }

        return 'user';
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.').' MB';
        }

        return number_format(max(1, (int) ceil($bytes / 1024)), 0, ',', '.').' KB';
    }

    /**
     * @return array{waitingOn: string|null, label: string, severity: string, type: string}|null
     */
    private function activeWorkflow(): ?array
    {
        $rescheduleRequest = $this->rescheduleRequests
            ->first(fn ($request): bool => in_array($request->status, AppointmentWorkflowStatus::activeRequestStatuses(), true));

        if ($rescheduleRequest !== null) {
            return [
                'type' => 'reschedule',
                'waitingOn' => $rescheduleRequest->waiting_on,
                'label' => AppointmentWorkflowStatus::waitingOnLabel($rescheduleRequest->waiting_on)
                    ?? AppointmentWorkflowStatus::label($rescheduleRequest->status),
                'severity' => $rescheduleRequest->waiting_on === 'user' ? 'warning' : 'neutral',
            ];
        }

        $refundRequest = $this->refundRequests
            ->first(fn ($request): bool => in_array($request->status, AppointmentWorkflowStatus::activeRequestStatuses(), true));

        if ($refundRequest !== null) {
            return [
                'type' => 'refund',
                'waitingOn' => $refundRequest->waiting_on,
                'label' => AppointmentWorkflowStatus::waitingOnLabel($refundRequest->waiting_on)
                    ?? AppointmentWorkflowStatus::label($refundRequest->status),
                'severity' => $refundRequest->status === 'failed_gateway' ? 'danger' : 'warning',
            ];
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildOutcome(): ?array
    {
        $outcome = $this->resource->relationLoaded('outcome') ? $this->outcome : null;
        $review = $this->resource->relationLoaded('review') ? $this->review : null;

        if ($outcome === null && $review === null) {
            return null;
        }

        return [
            'summary' => $outcome?->summary,
            'recommendations' => $outcome?->recommendations,
            'actionItems' => $outcome?->action_items ?? [],
            'followUpNotes' => $outcome?->follow_up_notes,
            'publishedAt' => $outcome?->published_at?->toISOString(),
            'publishedAtLabel' => $outcome?->published_at?->diffForHumans(),
            'publishedBy' => $outcome?->publishedBy ? [
                'id' => $outcome->publishedBy->id,
                'name' => $outcome->publishedBy->name,
            ] : null,
            'review' => $review ? [
                'id' => $review->id,
                'rating' => (int) $review->rating,
                'comment' => $review->comment,
                'isAnonymous' => (bool) $review->is_anonymous,
                'expertResponse' => $review->expert_response,
                'expertRespondedAt' => $review->expert_responded_at?->toISOString(),
                'expertRespondedAtLabel' => $review->expert_responded_at?->diffForHumans(),
                'createdAtLabel' => $review->created_at?->diffForHumans(),
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildSessionArtifacts(): ?array
    {
        $artifact = $this->resource->relationLoaded('sessionArtifact') ? $this->sessionArtifact : null;

        if ($artifact === null) {
            return null;
        }

        return [
            'id' => $artifact->id,
            'expertNotes' => $artifact->expert_notes,
            'hasRecording' => $artifact->hasRecording(),
            'recordingUrl' => $artifact->recording_url,
            'hasTranscript' => $artifact->hasTranscript(),
            'transcriptUrl' => $artifact->transcript_url,
            'aiNotesStatus' => $artifact->ai_notes_status,
            'updatedAtLabel' => $artifact->updated_at?->diffForHumans(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildDeliverables(): array
    {
        if (! $this->resource->relationLoaded('deliverables')) {
            return [];
        }

        return $this->deliverables->map(fn ($deliverable): array => [
            'id' => $deliverable->id,
            'name' => $deliverable->original_name,
            'mimeType' => $deliverable->mime_type,
            'sizeBytes' => $deliverable->size_bytes,
            'sizeLabel' => $this->formatBytes((int) $deliverable->size_bytes),
            'downloadUrl' => route('bookings.deliverables.download', [
                'appointment' => $this->id,
                'deliverable' => $deliverable->id,
            ], false),
            'createdAtLabel' => $deliverable->created_at?->diffForHumans(),
        ])->values()->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildActivityTimeline(): array
    {
        if (! $this->resource->relationLoaded('auditEvents')) {
            return [];
        }

        return $this->auditEvents->map(fn ($event): array => [
            'id' => $event->id,
            'eventType' => $event->event_type,
            'label' => AppointmentAuditLogger::eventLabel($event->event_type),
            'icon' => AppointmentAuditLogger::eventIcon($event->event_type),
            'actorName' => $event->actor?->name,
            'actorRole' => $event->actor_role,
            'metadata' => $event->metadata,
            'occurredAt' => $event->occurred_at?->toISOString(),
            'occurredAtLabel' => $event->occurred_at?->diffForHumans(),
        ])->values()->all();
    }
}
