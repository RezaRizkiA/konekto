<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\GetAdminManagementDataAction;
use App\Actions\Admin\GetAdminAppointmentDetailDataAction;
use App\Actions\Admin\ForceCancelAppointmentAction;
use App\Actions\Admin\ForceCompleteAppointmentAction;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Enums\MeetingPlatform;
use App\Enums\AppointmentStatus;
use App\Events\AppointmentUpdated;
use App\Support\AppointmentAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rules\Enum;
use Inertia\Inertia;
use Inertia\Response;

final class AppointmentController extends Controller
{
    public function index(Request $request, GetAdminManagementDataAction $action): Response
    {
        return Inertia::render('Admin/Appointments/Index', $action->appointments($request->only('search', 'status', 'from', 'to')));
    }

    public function show(Appointment $appointment, GetAdminAppointmentDetailDataAction $action): Response
    {
        return Inertia::render('Admin/Appointments/Show', $action->handle($appointment));
    }

    public function forceCancel(
        Appointment $appointment,
        Request $request,
        ForceCancelAppointmentAction $action,
    ): RedirectResponse {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $action->handle($appointment, $request->user(), $validated['reason']);

        return back()->with('success', 'Janji temu berhasil dibatalkan secara administratif.');
    }

    public function forceComplete(
        Appointment $appointment,
        Request $request,
        ForceCompleteAppointmentAction $action,
    ): RedirectResponse {
        $action->handle($appointment, $request->user());

        return back()->with('success', 'Janji temu berhasil diselesaikan secara administratif.');
    }

    public function updateMeetingLink(
        Appointment $appointment,
        Request $request,
    ): RedirectResponse {
        abort_unless(
            in_array(
                $appointment->status,
                [AppointmentStatus::Confirmed, AppointmentStatus::InProgress],
                true,
            ),
            422,
            'Link meeting hanya bisa diatur untuk booking terkonfirmasi atau sedang berlangsung.',
        );

        $validated = $request->validate([
            'meeting_link' => ['required', 'url', 'max:2048'],
            'meeting_platform' => ['required', new Enum(MeetingPlatform::class)],
        ]);

        $platform = MeetingPlatform::from($validated['meeting_platform']);

        $appointment->forceFill([
            'meeting_link' => $validated['meeting_link'],
            'meeting_platform' => $platform,
        ])->save();

        broadcast(new AppointmentUpdated($appointment, 'meeting_link_updated'));

        AppointmentAuditLogger::log(
            appointment: $appointment,
            eventType: AppointmentAuditLogger::MEETING_LINK_UPDATED,
            actor: $request->user(),
            actorRole: 'admin',
            metadata: [
                'meeting_platform' => $platform->value,
            ],
        );

        return back()->with('success', 'Link meeting berhasil diperbarui secara administratif.');
    }
}

