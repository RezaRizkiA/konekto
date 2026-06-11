<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppointmentRefundRequest;
use App\Models\AppointmentRescheduleRequest;
use App\Models\AppointmentSupportCase;
use App\Support\AppointmentWorkflowStatus;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

final class SupportQueueController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/SupportQueue/Index', [
            'supportCases' => AppointmentSupportCase::query()
                ->whereIn('status', AppointmentWorkflowStatus::activeRequestStatuses())
                ->with(['appointment.user:id,name', 'appointment.expert.user:id,name'])
                ->latest()
                ->limit(25)
                ->get()
                ->map(fn (AppointmentSupportCase $case): array => [
                    'id' => $case->id,
                    'appointmentId' => $case->appointment_id,
                    'subject' => $case->subject,
                    'type' => $case->type,
                    'categoryLabel' => AppointmentWorkflowStatus::supportCategoryLabel($case->category),
                    'statusLabel' => AppointmentWorkflowStatus::label($case->status),
                    'userName' => $case->appointment?->user?->name,
                    'expertName' => $case->appointment?->expert?->user?->name,
                    'createdAt' => $case->created_at?->diffForHumans(),
                    'bookingUrl' => route('bookings.show', ['appointment' => $case->appointment_id], false),
                ])->values(),
            'rescheduleRequests' => AppointmentRescheduleRequest::query()
                ->whereIn('status', AppointmentWorkflowStatus::activeRequestStatuses())
                ->with(['appointment.user:id,name', 'appointment.expert.user:id,name'])
                ->latest()
                ->limit(25)
                ->get()
                ->map(fn (AppointmentRescheduleRequest $request): array => [
                    'id' => $request->id,
                    'appointmentId' => $request->appointment_id,
                    'statusLabel' => AppointmentWorkflowStatus::label($request->status),
                    'waitingOnLabel' => AppointmentWorkflowStatus::waitingOnLabel($request->waiting_on),
                    'userName' => $request->appointment?->user?->name,
                    'expertName' => $request->appointment?->expert?->user?->name,
                    'currentSchedule' => $this->scheduleLabel($request->old_appointment_date, $request->old_start_time, $request->old_end_time),
                    'requestedSchedule' => $this->scheduleLabel($request->requested_appointment_date, $request->requested_start_time, $request->requested_end_time),
                    'reason' => $request->reason,
                    'bookingUrl' => route('bookings.show', ['appointment' => $request->appointment_id], false),
                ])->values(),
            'refundRequests' => AppointmentRefundRequest::query()
                ->whereIn('status', AppointmentWorkflowStatus::activeRequestStatuses())
                ->with(['appointment.user:id,name', 'appointment.expert.user:id,name'])
                ->latest()
                ->limit(25)
                ->get()
                ->map(fn (AppointmentRefundRequest $request): array => [
                    'id' => $request->id,
                    'appointmentId' => $request->appointment_id,
                    'statusLabel' => AppointmentWorkflowStatus::label($request->status),
                    'waitingOnLabel' => AppointmentWorkflowStatus::waitingOnLabel($request->waiting_on),
                    'userName' => $request->appointment?->user?->name,
                    'expertName' => $request->appointment?->expert?->user?->name,
                    'amountLabel' => $request->amount === null ? '-' : 'Rp '.number_format((float) $request->amount, 0, ',', '.'),
                    'reason' => $request->reason,
                    'bookingUrl' => route('bookings.show', ['appointment' => $request->appointment_id], false),
                ])->values(),
        ]);
    }

    private function scheduleLabel(mixed $date, mixed $startTime, mixed $endTime): string
    {
        if ($date === null || $startTime === null || $endTime === null) {
            return 'Belum lengkap';
        }

        return Carbon::parse($date)->format('d M Y').' · '.
            Carbon::parse($startTime)->format('H:i').' - '.
            Carbon::parse($endTime)->format('H:i');
    }
}
