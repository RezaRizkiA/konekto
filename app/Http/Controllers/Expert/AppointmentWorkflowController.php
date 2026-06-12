<?php

declare(strict_types=1);

namespace App\Http\Controllers\Expert;

use App\Actions\Bookings\ApproveAppointmentByExpertAction;
use App\Actions\Bookings\CreateAppointmentSupportCaseAction;
use App\Actions\Bookings\DecideAppointmentRescheduleRequestAction;
use App\Actions\Bookings\RejectAppointmentByExpertAction;
use App\Events\RescheduleRequestUpdated;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentRescheduleRequest;
use App\Support\AppointmentAuditLogger;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AppointmentWorkflowController extends Controller
{
    public function approve(
        Request $request,
        Appointment $appointment,
        ApproveAppointmentByExpertAction $action,
    ): RedirectResponse {
        $action->handle($appointment->loadMissing('expert'), $request->user());

        return back()->with('success', 'Booking berhasil dikonfirmasi.');
    }

    public function reject(
        Request $request,
        Appointment $appointment,
        RejectAppointmentByExpertAction $action,
    ): RedirectResponse {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $action->handle($appointment->loadMissing('expert'), $request->user(), trim($validated['reason']));

        return back()->with('success', 'Booking ditolak dan support case dibuka.');
    }

    public function approveReschedule(
        Request $request,
        AppointmentRescheduleRequest $rescheduleRequest,
        DecideAppointmentRescheduleRequestAction $action,
    ): RedirectResponse {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $action->approve($rescheduleRequest, $request->user(), false, $validated['note'] ?? null);

        return back()->with('success', 'Request reschedule disetujui dan jadwal booking diperbarui.');
    }

    public function declineReschedule(
        Request $request,
        AppointmentRescheduleRequest $rescheduleRequest,
        DecideAppointmentRescheduleRequestAction $action,
    ): RedirectResponse {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $action->decline($rescheduleRequest, $request->user(), false, $validated['note'] ?? null);

        return back()->with('success', 'Request reschedule ditolak.');
    }

    public function proposeReschedule(
        Request $request,
        Appointment $appointment,
        CreateAppointmentSupportCaseAction $supportCases,
    ): JsonResponse|RedirectResponse {
        $appointment->loadMissing('expert');

        abort_unless($appointment->expert?->user_id === $request->user()?->id, 403);
        abort_unless(! $appointment->status?->isFinal(), 422, 'Booking final tidak bisa di-reschedule.');
        abort_unless($this->startsAt($appointment)->subDays(2)->isFuture(), 422, 'Proposal reschedule expert hanya tersedia maksimal H-2 sebelum sesi. Gunakan support/admin override.');
        abort_unless(
            ! $appointment->rescheduleRequests()
                ->whereIn('status', ['open', 'in_review', 'pending_counterparty', 'pending_expert', 'pending_user'])
                ->exists(),
            422,
            'Request reschedule aktif sedang diproses.',
        );

        $validated = $request->validate([
            'requested_appointment_date' => ['required', 'date', 'after_or_equal:today'],
            'requested_start_time' => ['required', 'date_format:H:i'],
            'requested_end_time' => ['required', 'date_format:H:i', 'after:requested_start_time'],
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
                'requested_by_role' => 'expert',
                'old_appointment_date' => $appointment->appointment_date,
                'old_start_time' => $appointment->start_time,
                'old_end_time' => $appointment->end_time,
                'requested_appointment_date' => $validated['requested_appointment_date'],
                'requested_start_time' => $validated['requested_start_time'],
                'requested_end_time' => $validated['requested_end_time'],
                'reason' => trim($validated['reason']),
                'status' => 'pending_user',
                'waiting_on' => 'user',
            ]);
        });

        broadcast(new RescheduleRequestUpdated($rescheduleRequest, 'proposed'));

        AppointmentAuditLogger::log(
            appointment: $appointment,
            eventType: AppointmentAuditLogger::RESCHEDULE_REQUESTED,
            actor: $request->user(),
            actorRole: 'expert',
            metadata: [
                'reschedule_request_id' => $rescheduleRequest->id,
                'reason' => trim($validated['reason']),
            ],
        );

        if ($request->expectsJson()) {
            return response()->json(['rescheduleRequest' => ['id' => $rescheduleRequest->id]], 201);
        }

        return back()->with('success', 'Proposal reschedule dikirim ke user.');
    }

    private function startsAt(Appointment $appointment): Carbon
    {
        return Carbon::parse($appointment->appointment_date?->toDateString().' '.$appointment->start_time, config('app.timezone'));
    }
}
