<?php

declare(strict_types=1);

namespace App\Http\Controllers\User;

use App\Actions\Bookings\CreateAppointmentSupportCaseAction;
use App\Actions\Bookings\CreateAppointmentRescheduleRequestAction;
use App\Actions\Bookings\DecideAppointmentRescheduleRequestAction;
use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Events\RefundRequestUpdated;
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
            description: trim((string) ($validated['description'] ?? '')),
            category: $validated['category'] ?? null,
        );

        AppointmentAuditLogger::log(
            appointment: $appointment,
            eventType: AppointmentAuditLogger::SUPPORT_OPENED,
            actor: $request->user(),
            actorRole: 'user',
            metadata: ['support_case_id' => $supportCase->id, 'type' => $supportCase->type],
        );

        return response()->json([
            'supportCase' => [
                'id' => $supportCase->id,
                'status' => $supportCase->status,
            ],
        ], $supportCase->wasRecentlyCreated ? 201 : 200);
    }

    public function reschedule(
        Request $request,
        Appointment $appointment,
        CreateAppointmentRescheduleRequestAction $action,
    ): JsonResponse {
        Gate::authorize('view', $appointment);
        abort_unless($appointment->user_id === $request->user()->id, 403);
        $this->authorizePaidAppointment($appointment);

        $validated = $request->validate([
            'requested_appointment_date' => ['required', 'date', 'after_or_equal:today'],
            'requested_start_time' => ['required', 'date_format:H:i'],
            'requested_end_time' => ['required', 'date_format:H:i', 'after:requested_start_time'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $result = $action->handle($appointment, $request->user(), 'user', $validated);
        $action->dispatchEvents($result['request'], $result['message'], 'created');

        return response()->json(['rescheduleRequest' => ['id' => $result['request']->id]], 201);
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
            actionUrl: route('user.appointment.show', ['appointment' => $appointment->id], false).'#support-workflow',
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

    private function hasActiveSupportCase(Appointment $appointment): bool
    {
        return $appointment->supportCases()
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
