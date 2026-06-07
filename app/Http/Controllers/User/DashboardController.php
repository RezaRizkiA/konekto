<?php

namespace App\Http\Controllers\User;

use App\Actions\Bookings\GetBookingIndexDataAction;
use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Support\AppointmentRealtimePayload;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the user dashboard.
     */
    public function index(Request $request, GetBookingIndexDataAction $bookingIndexData): Response
    {
        $user = $request->user();

        $upcomingSession = Appointment::query()
            ->forUser($user)
            ->with([
                'expert.user:id,name,avatar',
                'consultationPackage:id,name',
                'transaction' => fn ($query) => $query->select([
                    'transactions.id',
                    'transactions.appointment_id',
                    'transactions.payment_status',
                    'transactions.payment_gateway',
                ]),
            ])
            ->whereDate('appointment_date', '>=', now()->toDateString())
            ->whereIn('status', [
                AppointmentStatus::PendingExpert,
                AppointmentStatus::Confirmed,
                AppointmentStatus::InProgress,
            ])
            ->whereHas('transaction', function ($query): void {
                $query->where('transactions.payment_status', PaymentStatus::Paid);
            })
            ->orderBy('appointment_date')
            ->orderBy('start_time')
            ->first();

        return Inertia::render('User/Dashboard', [
            'upcomingSession' => $upcomingSession
                ? $this->formatUpcomingSession($upcomingSession)
                : null,
            'recentBookings' => array_slice($bookingIndexData->handle($user)['bookings'], 0, 3),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatUpcomingSession(Appointment $appointment): array
    {
        return AppointmentRealtimePayload::appointment($appointment);
    }
}
