<?php

declare(strict_types=1);

namespace App\Http\Controllers\Booking;

use App\Actions\Bookings\CreateBookingAction;
use App\Actions\Bookings\GetAvailableSlotsAction;
use App\Actions\Bookings\GetBookingShowDataAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\GetAvailableSlotsRequest;
use App\Http\Requests\Booking\StoreBookingRequest;
use App\Models\Appointment;
use App\Models\Expert;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class BookingController extends Controller
{
    public function availableSlots(
        GetAvailableSlotsRequest $request,
        Expert $expert,
        GetAvailableSlotsAction $action,
    ): JsonResponse {
        $data = $request->validated();

        return response()->json([
            'slots' => $action->handle(
                expert: $expert,
                consultationPackageId: (int) $data['consultation_package_id'],
                days: (int) ($data['days'] ?? 30),
            ),
        ]);
    }

    public function store(StoreBookingRequest $request, Expert $expert, CreateBookingAction $action): RedirectResponse
    {
        $appointment = $action->handle(
            user: $request->user(),
            expert: $expert,
            data: $request->validated(),
        );

        return redirect()
            ->route('bookings.show', ['appointment' => $appointment->id])
            ->with('success', 'Pemesanan jadwal berhasil dibuat.');
    }

    public function show(Appointment $appointment, GetBookingShowDataAction $action): Response
    {
        return Inertia::render('Bookings/Show', $action->handle(
            user: request()->user(),
            appointment: $appointment,
        ));
    }
}
