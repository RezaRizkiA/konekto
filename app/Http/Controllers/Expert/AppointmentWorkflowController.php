<?php

declare(strict_types=1);

namespace App\Http\Controllers\Expert;

use App\Actions\Bookings\ApproveAppointmentByExpertAction;
use App\Actions\Bookings\RejectAppointmentByExpertAction;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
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
}
