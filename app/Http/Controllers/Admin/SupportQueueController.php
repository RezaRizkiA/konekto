<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppointmentRefundRequest;
use App\Models\AppointmentRescheduleRequest;
use App\Models\AppointmentSupportCase;
use App\Support\AppointmentWorkflowStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

final class SupportQueueController extends Controller
{
    public function index(Request $request): Response
    {
        $type = $request->string('type')->toString();
        $waitingOn = $request->string('waiting_on')->toString();
        $sla = $request->string('sla')->toString();
        $filters = [
            'type' => in_array($type, ['support', 'refund', 'reschedule'], true) ? $type : 'all',
            'waiting_on' => in_array($waitingOn, ['user', 'expert', 'admin'], true) ? $waitingOn : 'all',
            'sla' => in_array($sla, ['normal', 'urgent', 'overdue'], true) ? $sla : 'all',
        ];

        return Inertia::render('Admin/SupportQueue/Index', [
            'filters' => $filters,
            'supportCases' => AppointmentSupportCase::query()
                ->whereIn('status', AppointmentWorkflowStatus::activeRequestStatuses())
                ->with(['appointment.user:id,name', 'appointment.expert.user:id,name', 'notes' => fn ($query) => $query->latest()->limit(1)])
                ->when($filters['type'] !== 'all' && $filters['type'] !== 'support', fn ($query) => $query->whereRaw('1 = 0'))
                ->when($filters['sla'] !== 'all', fn ($query) => $this->applySlaFilter($query, $filters['sla']))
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
                    'slaState' => $this->slaState($case->created_at),
                    'latestInternalNote' => $case->notes->first()?->body,
                    'bookingUrl' => route('admin.appointment.show', ['appointment' => $case->appointment_id], false),
                ])->values(),
            'rescheduleRequests' => AppointmentRescheduleRequest::query()
                ->whereIn('status', AppointmentWorkflowStatus::activeRequestStatuses())
                ->with(['appointment.user:id,name', 'appointment.expert.user:id,name'])
                ->when($filters['type'] !== 'all' && $filters['type'] !== 'reschedule', fn ($query) => $query->whereRaw('1 = 0'))
                ->when($filters['waiting_on'] !== 'all', fn ($query) => $query->where('waiting_on', $filters['waiting_on']))
                ->when($filters['sla'] !== 'all', fn ($query) => $this->applySlaFilter($query, $filters['sla']))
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
                    'slaState' => $this->slaState($request->created_at),
                    'bookingUrl' => route('admin.appointment.show', ['appointment' => $request->appointment_id], false),
                ])->values(),
            'refundRequests' => AppointmentRefundRequest::query()
                ->whereIn('status', AppointmentWorkflowStatus::activeRequestStatuses())
                ->with(['appointment.user:id,name', 'appointment.expert.user:id,name'])
                ->when($filters['type'] !== 'all' && $filters['type'] !== 'refund', fn ($query) => $query->whereRaw('1 = 0'))
                ->when($filters['waiting_on'] !== 'all', fn ($query) => $query->where('waiting_on', $filters['waiting_on']))
                ->when($filters['sla'] !== 'all', fn ($query) => $this->applySlaFilter($query, $filters['sla']))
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
                    'gatewayStatus' => $request->gateway_status,
                    'gatewayError' => $request->gateway_error,
                    'canRetryGateway' => in_array($request->status, ['processing_gateway', 'failed_gateway'], true),
                    'slaState' => $this->slaState($request->created_at),
                    'bookingUrl' => route('admin.appointment.show', ['appointment' => $request->appointment_id], false),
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

    private function slaState(?Carbon $createdAt): string
    {
        if ($createdAt === null) {
            return 'normal';
        }

        return match (true) {
            $createdAt->lessThanOrEqualTo(now()->subHours(24)) => 'overdue',
            $createdAt->lessThanOrEqualTo(now()->subHours(12)) => 'urgent',
            default => 'normal',
        };
    }

    private function applySlaFilter($query, string $sla)
    {
        return match ($sla) {
            'overdue' => $query->where('created_at', '<=', now()->subHours(24)),
            'urgent' => $query->where('created_at', '<=', now()->subHours(12))->where('created_at', '>', now()->subHours(24)),
            'normal' => $query->where('created_at', '>', now()->subHours(12)),
            default => $query,
        };
    }
}
