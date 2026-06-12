<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Bookings\DecideAppointmentRefundRequestAction;
use App\Actions\Bookings\DecideAppointmentRescheduleRequestAction;
use App\Actions\Bookings\ExecuteApprovedRefundRequestAction;
use App\Http\Controllers\Controller;
use App\Models\AppointmentRefundRequest;
use App\Models\AppointmentRescheduleRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class AppointmentWorkflowController extends Controller
{
    public function approveReschedule(
        Request $request,
        AppointmentRescheduleRequest $rescheduleRequest,
        DecideAppointmentRescheduleRequestAction $action,
    ): RedirectResponse {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $action->approve($rescheduleRequest, $request->user(), true, $validated['note'] ?? null);

        return back()->with('success', 'Request reschedule disetujui oleh admin.');
    }

    public function declineReschedule(
        Request $request,
        AppointmentRescheduleRequest $rescheduleRequest,
        DecideAppointmentRescheduleRequestAction $action,
    ): RedirectResponse {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $action->decline($rescheduleRequest, $request->user(), true, $validated['note'] ?? null);

        return back()->with('success', 'Request reschedule ditolak oleh admin.');
    }

    public function approveRefund(
        Request $request,
        AppointmentRefundRequest $refundRequest,
        DecideAppointmentRefundRequestAction $action,
        ExecuteApprovedRefundRequestAction $executeRefund,
    ): RedirectResponse {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $refundRequest = $action->approve($refundRequest, $request->user(), $validated['note'] ?? null);
        $refundRequest = $executeRefund->handle($refundRequest);

        if ($refundRequest->status === 'failed_gateway') {
            return back()->withErrors(['refund' => $refundRequest->gateway_error ?? 'Refund gateway gagal diproses.']);
        }

        return back()->with('success', 'Refund request disetujui dan sedang diproses payment gateway.');
    }

    public function retryRefundGateway(
        AppointmentRefundRequest $refundRequest,
        ExecuteApprovedRefundRequestAction $executeRefund,
    ): RedirectResponse {
        $refundRequest = $executeRefund->handle($refundRequest);

        if ($refundRequest->status === 'failed_gateway') {
            return back()->withErrors(['refund' => $refundRequest->gateway_error ?? 'Refund gateway gagal diproses.']);
        }

        return back()->with('success', 'Refund gateway retry sedang diproses.');
    }

    public function declineRefund(
        Request $request,
        AppointmentRefundRequest $refundRequest,
        DecideAppointmentRefundRequestAction $action,
    ): RedirectResponse {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $action->decline($refundRequest, $request->user(), $validated['note'] ?? null);

        return back()->with('success', 'Refund request ditolak.');
    }
}
