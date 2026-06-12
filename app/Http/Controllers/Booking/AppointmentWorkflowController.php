<?php

declare(strict_types=1);

namespace App\Http\Controllers\Booking;

use App\Actions\Bookings\CreateAppointmentSupportCaseAction;
use App\Actions\Bookings\DecideAppointmentRescheduleRequestAction;
use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Events\RefundRequestUpdated;
use App\Events\RescheduleRequestUpdated;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentRefundRequest;
use App\Models\AppointmentRescheduleRequest;
use App\Services\Notifications\NotificationService;
use App\Support\AppointmentAuditLogger;
use App\Support\AppointmentWorkflowStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Carbon\Carbon;

final class AppointmentWorkflowController extends Controller
{
    public function support(
        Request $request,
        Appointment $appointment,
        CreateAppointmentSupportCaseAction $supportCases,
    ): JsonResponse {
        Gate::authorize('view', $appointment);
        abort_unless($appointment->user_id === $request->user()->id, 403);
        $this->authorizePaidAppointment($appointment);
        abort_unless(
            ! $this->hasActiveSupportCase($appointment),
            422,
            'Support case aktif sedang ditinjau.',
        );

        $validated = $request->validate([
            'type' => ['nullable', 'string', 'in:expert_no_response,expert_rejected,reschedule_request,refund_request,manual_support'],
            'category' => ['required_without:type', 'required_if:type,manual_support', 'nullable', 'string', 'in:expert_response,meeting_access,payment,technical_issue,refund,reschedule,other'],
            'description' => ['required_without:type', 'required_if:type,manual_support', 'nullable', 'string', 'min:10', 'max:1000'],
        ]);

        $supportCase = $supportCases->handle(
            appointment: $appointment,
            type: $validated['type'] ?? 'manual_support',
            openedBy: $request->user(),
            description: isset($validated['description']) ? trim($validated['description']) : null,
            category: $validated['category'] ?? null,
        );

        return response()->json([
            'supportCase' => [
                'id' => $supportCase->id,
                'type' => $supportCase->type,
                'category' => $supportCase->category,
                'status' => $supportCase->status,
            ],
        ], $supportCase->wasRecentlyCreated ? 201 : 200);
    }

    public function reschedule(Request $request, Appointment $appointment, CreateAppointmentSupportCaseAction $supportCases): JsonResponse
    {
        Gate::authorize('view', $appointment);
        abort_unless($appointment->user_id === $request->user()->id, 403);
        $this->authorizePaidAppointment($appointment);
        abort_unless(! $appointment->status?->isFinal(), 422, 'Booking final tidak bisa di-reschedule dari flow ini.');
        abort_unless($this->startsAt($appointment)->subDay()->isFuture(), 422, 'Reschedule user hanya tersedia maksimal H-24 sebelum sesi.');
        abort_unless(
            ! $this->hasActiveRescheduleRequest($appointment),
            422,
            'Request reschedule aktif sedang diproses.',
        );

        $validated = $request->validate([
            'requested_appointment_date' => ['nullable', 'date', 'after_or_equal:today'],
            'requested_start_time' => ['nullable', 'date_format:H:i'],
            'requested_end_time' => ['nullable', 'date_format:H:i', 'after:requested_start_time'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $rescheduleRequest = DB::transaction(function () use ($appointment, $request, $supportCases, $validated): AppointmentRescheduleRequest {
            $supportCase = $supportCases->handle(
                appointment: $appointment,
                type: 'reschedule_request',
                openedBy: $request->user(),
                description: trim($validated['reason']),
            );

            return AppointmentRescheduleRequest::query()->create([
                'appointment_id' => $appointment->id,
                'support_case_id' => $supportCase->id,
                'requested_by_user_id' => $request->user()->id,
                'requested_by_role' => 'user',
                'old_appointment_date' => $appointment->appointment_date,
                'old_start_time' => $appointment->start_time,
                'old_end_time' => $appointment->end_time,
                'requested_appointment_date' => $validated['requested_appointment_date'] ?? null,
                'requested_start_time' => $validated['requested_start_time'] ?? null,
                'requested_end_time' => $validated['requested_end_time'] ?? null,
                'reason' => trim($validated['reason']),
                'status' => 'pending_expert',
                'waiting_on' => 'expert',
            ]);
        });

        broadcast(new RescheduleRequestUpdated($rescheduleRequest, 'created'));

        AppointmentAuditLogger::log(
            appointment: $appointment,
            eventType: AppointmentAuditLogger::RESCHEDULE_REQUESTED,
            actor: $request->user(),
            actorRole: 'user',
            metadata: [
                'reschedule_request_id' => $rescheduleRequest->id,
                'reason' => trim($validated['reason']),
            ],
        );

        return response()->json(['rescheduleRequest' => ['id' => $rescheduleRequest->id]], 201);
    }

    public function refund(
        Request $request,
        Appointment $appointment,
        CreateAppointmentSupportCaseAction $supportCases,
        NotificationService $notifications,
    ): JsonResponse {
        Gate::authorize('view', $appointment);
        abort_unless($appointment->user_id === $request->user()->id, 403);
        $this->authorizePaidAppointment($appointment);
        abort_unless(
            in_array($appointment->status, [
                AppointmentStatus::PendingExpert,
                AppointmentStatus::Rejected,
                AppointmentStatus::Cancelled,
                AppointmentStatus::Expired,
            ], true) || $appointment->support_escalated_at !== null,
            422,
            'Refund request belum tersedia untuk status booking ini.',
        );
        abort_unless(
            ! $this->hasActiveRefundRequest($appointment),
            422,
            'Refund request aktif sedang diproses.',
        );

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $refundRequest = DB::transaction(function () use ($appointment, $request, $supportCases, $validated): AppointmentRefundRequest {
            $supportCase = $supportCases->handle(
                appointment: $appointment,
                type: 'refund_request',
                openedBy: $request->user(),
                description: trim($validated['reason']),
            );

            return AppointmentRefundRequest::query()->create([
                'appointment_id' => $appointment->id,
                'transaction_id' => $appointment->transaction?->id,
                'support_case_id' => $supportCase->id,
                'requested_by_user_id' => $request->user()->id,
                'amount' => $appointment->transaction?->amount,
                'reason' => trim($validated['reason']),
                'status' => 'in_review',
                'waiting_on' => 'admin',
            ]);
        });

        $notifications->create(
            user: $appointment->user_id,
            type: 'refund_request_created',
            title: 'Refund request dikirim',
            message: 'Tim support akan meninjau refund sebelum proses payment gateway.',
            actionUrl: route('bookings.show', ['appointment' => $appointment->id], false).'#support-workflow',
            actionText: 'Lihat Request',
            data: [
                'appointment_id' => $appointment->id,
                'refund_request_id' => $refundRequest->id,
            ],
            priority: 'high',
            icon: 'receipt',
            notifiable: $refundRequest,
        );

        broadcast(new RefundRequestUpdated($refundRequest, 'created'));

        AppointmentAuditLogger::log(
            appointment: $appointment,
            eventType: AppointmentAuditLogger::REFUND_REQUESTED,
            actor: $request->user(),
            actorRole: 'user',
            metadata: [
                'refund_request_id' => $refundRequest->id,
                'amount' => $refundRequest->amount,
            ],
        );

        return response()->json(['refundRequest' => ['id' => $refundRequest->id]], 201);
    }

    public function approveReschedule(
        Request $request,
        AppointmentRescheduleRequest $rescheduleRequest,
        DecideAppointmentRescheduleRequestAction $action,
    ): JsonResponse {
        abort_unless($rescheduleRequest->appointment?->user_id === $request->user()?->id, 403);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $action->approve($rescheduleRequest, $request->user(), false, $validated['note'] ?? null);

        return response()->json(['rescheduleRequest' => ['id' => $rescheduleRequest->id]]);
    }

    public function declineReschedule(
        Request $request,
        AppointmentRescheduleRequest $rescheduleRequest,
        DecideAppointmentRescheduleRequestAction $action,
    ): JsonResponse {
        abort_unless($rescheduleRequest->appointment?->user_id === $request->user()?->id, 403);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $action->decline($rescheduleRequest, $request->user(), false, $validated['note'] ?? null);

        return response()->json(['rescheduleRequest' => ['id' => $rescheduleRequest->id]]);
    }

    private function authorizePaidAppointment(Appointment $appointment): void
    {
        $appointment->loadMissing('transaction');

        abort_unless($appointment->transaction?->payment_status === PaymentStatus::Paid, 403);
    }

    private function startsAt(Appointment $appointment): Carbon
    {
        return Carbon::parse($appointment->appointment_date?->toDateString().' '.$appointment->start_time, config('app.timezone'));
    }

    private function hasActiveSupportCase(Appointment $appointment): bool
    {
        return $appointment->supportCases()
            ->whereIn('status', AppointmentWorkflowStatus::activeRequestStatuses())
            ->exists();
    }

    private function hasActiveRescheduleRequest(Appointment $appointment): bool
    {
        return $appointment->rescheduleRequests()
            ->whereIn('status', AppointmentWorkflowStatus::activeRequestStatuses())
            ->exists();
    }

    private function hasActiveRefundRequest(Appointment $appointment): bool
    {
        return $appointment->refundRequests()
            ->whereIn('status', AppointmentWorkflowStatus::activeRequestStatuses())
            ->exists();
    }
}
