<?php

declare(strict_types=1);

namespace App\Http\Controllers\User;

use App\Actions\Bookings\GetBookingIndexDataAction;
use App\Actions\Bookings\GetBookingShowDataAction;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

final class AppointmentController extends Controller
{
    public function index(Request $request, GetBookingIndexDataAction $action): Response|RedirectResponse
    {
        $filters = [
            'status' => $request->query('status'),
            'search' => $request->query('search'),
            'sort' => $request->query('sort'),
            'date' => $request->query('date'),
            'view' => $request->query('view'),
            'calendar_view' => $request->query('calendar_view'),
            'anchor_date' => $request->query('anchor_date'),
            'page' => $request->query('page'),
        ];

        try {
            $data = $action->handle(
                user: $request->user(),
                filters: $filters,
            );

            return Inertia::render('User/Appointments/Index', $data);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('user.dashboard')
                ->with('error', 'Data booking gagal dimuat. Silakan coba lagi.');
        }
    }

    public function show(
        Request $request,
        Appointment $appointment,
        GetBookingShowDataAction $action,
    ): Response|RedirectResponse {
        Gate::authorize('view', $appointment);

        try {
            $data = $action->handle(
                user: $request->user(),
                appointment: $appointment,
            );

            return Inertia::render('User/Appointments/Show', $data);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('user.appointments.index')
                ->with('error', 'Detail booking gagal dimuat. Silakan coba lagi.');
        }
    }
}
