<?php

declare(strict_types=1);

namespace App\Http\Controllers\Booking;

use App\Actions\Bookings\CancelBookingAction;
use App\Actions\Bookings\CreateBookingAction;
use App\Actions\Bookings\ExpirePendingPaymentAppointmentsAction;
use App\Actions\Bookings\GetAvailableSlotsAction;
use App\Actions\Bookings\GetBookingIndexDataAction;
use App\Actions\Bookings\GetBookingShowDataAction;
use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\GetAvailableSlotsRequest;
use App\Http\Requests\Booking\StoreBookingRequest;
use App\Models\Appointment;
use App\Models\Expert;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

final class BookingController extends Controller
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

            return Inertia::render('Bookings/Index', $data);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('user.dashboard')
                ->with('error', 'Data booking gagal dimuat. Silakan coba lagi.');
        }
    }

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
                skillId: isset($data['skill_id']) ? (int) $data['skill_id'] : null,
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
            ->route('bookings.checkout', ['appointment' => $appointment->id])
            ->with('success', 'Pemesanan jadwal berhasil dibuat.');
    }

    public function checkout(
        Appointment $appointment,
        GetBookingShowDataAction $action,
        ExpirePendingPaymentAppointmentsAction $expirePendingPayments,
    ): Response|RedirectResponse
    {
        Gate::authorize('view', $appointment);

        abort_unless($appointment->user_id === request()->user()?->id, 403);

        $expirePendingPayments->expireAppointmentIfPastDue($appointment);
        $appointment->refresh();

        if ($appointment->status !== AppointmentStatus::PendingPayment) {
            return redirect()
                ->route('bookings.show', ['appointment' => $appointment->id])
                ->with('warning', 'Batas pembayaran pesanan ini sudah berakhir.');
        }

        return Inertia::render('Bookings/Checkout', array_merge($action->handle(
            user: request()->user(),
            appointment: $appointment,
        ), [
            'midtransClientKey' => config('services.midtrans.client_key'),
            'midtransSnapScriptUrl' => config('services.midtrans.snap_script_url'),
        ]));
    }

    public function cancel(Appointment $appointment, CancelBookingAction $action): RedirectResponse
    {
        Gate::authorize('view', $appointment);

        abort_unless($appointment->user_id === request()->user()?->id, 403);

        $action->handle(
            appointment: $appointment,
            user: request()->user(),
        );

        return redirect()
            ->route('bookings.show', ['appointment' => $appointment->id])
            ->with('success', 'Pesanan berhasil dibatalkan.');
    }

    public function show(
        Appointment $appointment,
        GetBookingShowDataAction $action,
        ExpirePendingPaymentAppointmentsAction $expirePendingPayments,
    ): Response
    {
        Gate::authorize('view', $appointment);

        $expirePendingPayments->expireAppointmentIfPastDue($appointment);
        $appointment->refresh();

        return Inertia::render('Bookings/Show', $action->handle(
            user: request()->user(),
            appointment: $appointment,
        ));
    }
}
