<?php

declare(strict_types=1);

namespace App\Http\Controllers\Expert;

use App\Actions\Bookings\ApproveAppointmentByExpertAction;
use App\Actions\Bookings\CompleteAppointmentByExpertAction;
use App\Actions\Bookings\CreateAppointmentRescheduleRequestAction;
use App\Actions\Bookings\DecideAppointmentRescheduleRequestAction;
use App\Actions\Bookings\RejectAppointmentByExpertAction;
use App\Actions\Bookings\UpdateAppointmentMeetingLinkAction;
use App\Enums\MeetingPlatform;
use App\Http\Controllers\Controller;
use App\Http\Requests\Expert\DecideRescheduleRequest;
use App\Http\Requests\Expert\ProposeAppointmentRescheduleRequest;
use App\Http\Requests\Expert\RejectAppointmentRequest;
use App\Http\Requests\Expert\UpdateAppointmentMeetingLinkRequest;
use App\Models\Appointment;
use App\Models\AppointmentRescheduleRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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
        RejectAppointmentRequest $request,
        Appointment $appointment,
        RejectAppointmentByExpertAction $action,
    ): RedirectResponse {
        $validated = $request->validated();

        $action->handle($appointment->loadMissing('expert'), $request->user(), trim($validated['reason']));

        return back()->with('success', 'Booking ditolak dan support case dibuka.');
    }

    public function approveReschedule(
        DecideRescheduleRequest $request,
        AppointmentRescheduleRequest $rescheduleRequest,
        DecideAppointmentRescheduleRequestAction $action,
    ): RedirectResponse {
        $validated = $request->validated();

        $action->approve($rescheduleRequest, $request->user(), false, $validated['note'] ?? null);

        return back()->with('success', 'Request reschedule disetujui dan jadwal booking diperbarui.');
    }

    public function declineReschedule(
        DecideRescheduleRequest $request,
        AppointmentRescheduleRequest $rescheduleRequest,
        DecideAppointmentRescheduleRequestAction $action,
    ): RedirectResponse {
        $validated = $request->validated();

        $action->decline($rescheduleRequest, $request->user(), false, $validated['note'] ?? null);

        return back()->with('success', 'Request reschedule ditolak.');
    }

    public function proposeReschedule(
        ProposeAppointmentRescheduleRequest $request,
        Appointment $appointment,
        CreateAppointmentRescheduleRequestAction $action,
    ): JsonResponse|RedirectResponse {
        $appointment->loadMissing('expert');

        abort_unless($appointment->expert?->user_id === $request->user()?->id, 403);

        $validated = $request->validated();

        $result = $action->handle($appointment, $request->user(), 'expert', $validated);
        $action->dispatchEvents($result['request'], $result['message'], 'proposed');

        if ($request->expectsJson()) {
            return response()->json(['rescheduleRequest' => ['id' => $result['request']->id]], 201);
        }

        return back()->with('success', 'Proposal reschedule dikirim ke user.');
    }

    public function updateMeetingLink(
        UpdateAppointmentMeetingLinkRequest $request,
        Appointment $appointment,
        UpdateAppointmentMeetingLinkAction $action,
    ): RedirectResponse {
        $validated = $request->validated();

        $action->handle(
            appointment: $appointment,
            expertUser: $request->user(),
            meetingLink: $validated['meeting_link'],
            meetingPlatform: isset($validated['meeting_platform'])
                ? MeetingPlatform::from($validated['meeting_platform'])
                : MeetingPlatform::Other,
        );

        return back()->with('success', 'Link meeting berhasil disimpan.');
    }

    public function complete(
        Request $request,
        Appointment $appointment,
        CompleteAppointmentByExpertAction $action,
    ): RedirectResponse {
        $action->handle($appointment, $request->user());

        return back()->with('success', 'Sesi berhasil diselesaikan.');
    }
}
