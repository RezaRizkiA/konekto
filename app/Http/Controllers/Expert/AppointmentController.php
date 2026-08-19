<?php

declare(strict_types=1);

namespace App\Http\Controllers\Expert;

use App\Actions\Bookings\GetBookingShowDataAction;
use App\Actions\Experts\GetExpertAppointmentIndexDataAction;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class AppointmentController extends Controller
{
    public function index(Request $request, GetExpertAppointmentIndexDataAction $action): Response
    {
        return Inertia::render('Experts/Appointments/Index', $action->handle(
            user: $request->user(),
            filters: [
                'status' => $request->query('status'),
                'search' => $request->query('search'),
                'sort' => $request->query('sort'),
                'date' => $request->query('date'),
                'view' => $request->query('view'),
                'calendar_view' => $request->query('calendar_view'),
                'anchor_date' => $request->query('anchor_date'),
                'page' => $request->query('page'),
            ],
        ));
    }

    public function show(Request $request, Appointment $appointment, GetBookingShowDataAction $action): Response
    {
        abort_unless($appointment->expert?->user_id === $request->user()->id, 403);

        return Inertia::render('Experts/Appointments/Show', $action->handle(
            user: $request->user(),
            appointment: $appointment,
        ));
    }

    public function showJson(Request $request, Appointment $appointment, GetBookingShowDataAction $action): JsonResponse
    {
        abort_unless($appointment->expert?->user_id === $request->user()->id, 403);

        return response()->json($action->handle(
            user: $request->user(),
            appointment: $appointment,
        ));
    }
}

