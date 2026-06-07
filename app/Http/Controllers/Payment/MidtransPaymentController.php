<?php

declare(strict_types=1);

namespace App\Http\Controllers\Payment;

use App\Actions\Bookings\ExpirePendingPaymentAppointmentsAction;
use App\Actions\Payments\CreateMidtransSnapTokenAction;
use App\Actions\Payments\HandleMidtransNotificationAction;
use App\Actions\Payments\SyncMidtransTransactionStatusAction;
use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class MidtransPaymentController extends Controller
{
    public function snapToken(
        Request $request,
        Appointment $appointment,
        CreateMidtransSnapTokenAction $action,
        ExpirePendingPaymentAppointmentsAction $expirePendingPayments,
    ): JsonResponse {
        Gate::authorize('view', $appointment);

        abort_unless($appointment->user_id === $request->user()?->id, 403);
        $expirePendingPayments->expireAppointmentIfPastDue($appointment);
        $appointment->refresh();
        abort_unless($appointment->status === AppointmentStatus::PendingPayment, 422);

        return response()->json($action->handle($appointment));
    }

    public function notification(Request $request, HandleMidtransNotificationAction $action): JsonResponse
    {
        $action->handle($request->all());

        return response()->json(['ok' => true]);
    }

    public function syncStatus(
        Request $request,
        Appointment $appointment,
        SyncMidtransTransactionStatusAction $action,
        ExpirePendingPaymentAppointmentsAction $expirePendingPayments,
    ): JsonResponse {
        Gate::authorize('view', $appointment);

        abort_unless($appointment->user_id === $request->user()?->id, 403);
        $expirePendingPayments->expireAppointmentIfPastDue($appointment);
        $appointment->refresh();

        return response()->json($action->handle($appointment));
    }
}
