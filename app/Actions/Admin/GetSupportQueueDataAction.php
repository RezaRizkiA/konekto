<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Models\AppointmentRefundRequest;
use App\Models\AppointmentRescheduleRequest;
use App\Models\AppointmentSupportCase;
use App\Support\AppointmentWorkflowStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

final readonly class GetSupportQueueDataAction
{
    /**
     * @return array{
     *     filters: array{type: string, waiting_on: string, sla: string},
     *     supportCases: array<int, array<string, mixed>>,
     *     refundRequests: array<int, array<string, mixed>>,
     *     rescheduleRequests: array<int, array<string, mixed>>
     * }
     */
    public function handle(Request $request): array
    {
        $type = $request->string('type')->toString();
        $waitingOn = $request->string('waiting_on')->toString();
        $sla = $request->string('sla')->toString();

        $filters = [
            'type' => in_array($type, ['support', 'refund', 'reschedule'], true) ? $type : 'all',
            'waiting_on' => in_array($waitingOn, ['user', 'expert', 'admin'], true) ? $waitingOn : 'all',
            'sla' => in_array($sla, ['normal', 'urgent', 'overdue'], true) ? $sla : 'all',
        ];

        $supportCases = AppointmentSupportCase::query()
            ->whereIn('status', AppointmentWorkflowStatus::activeRequestStatuses())
            ->with(['appointment.user:id,name', 'appointment.expert.user:id,name', 'notes' => fn ($query) => $query->latest()->limit(1)])
            ->when($filters['type'] !== 'all' && $filters['type'] !== 'support', fn ($query) => $query->whereRaw('1 = 0'))
            ->when($filters['sla'] !== 'all', fn ($query) => $this->applySlaFilter($query, $filters['sla']))
            ->latest()
            ->limit(25)
            ->get()
            ->map(fn (AppointmentSupportCase $case) => [
                'id' => $case->id,
                'appointmentId' => $case->appointment_id,
                'type' => 'support',
                'subject' => $case->subject ?? 'Kasus Dukungan Pelanggan',
                'title' => $case->subject ?? 'Kasus Dukungan Pelanggan',
                'categoryLabel' => ucfirst(str_replace('_', ' ', $case->category ?? 'General')),
                'statusLabel' => ucfirst($case->status),
                'description' => $case->description,
                'status' => $case->status,
                'waitingOn' => 'admin',
                'waitingOnLabel' => 'Menunggu admin',
                'createdAt' => $case->created_at?->toISOString(),
                'userName' => $case->appointment?->user?->name,
                'clientName' => $case->appointment?->user?->name,
                'expertName' => $case->appointment?->expert?->user?->name,
                'latestInternalNote' => $case->notes->first()?->body,
                'latestNote' => $case->notes->first()?->body,
                'slaState' => $this->calculateSlaStatus($case->created_at),
                'slaStatus' => $this->calculateSlaStatus($case->created_at),
                'bookingUrl' => route('admin.appointment.show', $case->appointment_id),
            ])
            ->filter(fn (array $item) => $filters['waiting_on'] === 'all' || $item['waitingOn'] === $filters['waiting_on'])
            ->values()
            ->all();

        $refundRequests = AppointmentRefundRequest::query()
            ->whereIn('status', AppointmentWorkflowStatus::activeRequestStatuses())
            ->with(['appointment.user:id,name', 'appointment.expert.user:id,name', 'appointment.transaction'])
            ->when($filters['type'] !== 'all' && $filters['type'] !== 'refund', fn ($query) => $query->whereRaw('1 = 0'))
            ->when($filters['sla'] !== 'all', fn ($query) => $this->applySlaFilter($query, $filters['sla']))
            ->latest()
            ->limit(25)
            ->get()
            ->map(fn (AppointmentRefundRequest $refund) => [
                'id' => $refund->id,
                'appointmentId' => $refund->appointment_id,
                'type' => 'refund',
                'title' => 'Pengajuan Pengembalian Dana',
                'statusLabel' => ucfirst($refund->status),
                'amountLabel' => $refund->appointment?->transaction ? 'Rp '.number_format((float) $refund->appointment->transaction->amount, 0, ',', '.') : '-',
                'reason' => $refund->reason,
                'description' => $refund->reason,
                'status' => $refund->status,
                'waitingOn' => 'admin',
                'waitingOnLabel' => 'Menunggu admin',
                'gatewayStatus' => $refund->gateway_status,
                'gatewayError' => $refund->gateway_error,
                'canRetryGateway' => in_array($refund->status, ['failed', 'failed_gateway'], true),
                'canApprove' => in_array($refund->status, ['open', 'in_review'], true),
                'canDecline' => in_array($refund->status, ['open', 'in_review'], true),
                'createdAt' => $refund->created_at?->toISOString(),
                'userName' => $refund->appointment?->user?->name,
                'clientName' => $refund->appointment?->user?->name,
                'expertName' => $refund->appointment?->expert?->user?->name,
                'latestNote' => null,
                'slaState' => $this->calculateSlaStatus($refund->created_at),
                'slaStatus' => $this->calculateSlaStatus($refund->created_at),
                'bookingUrl' => route('admin.appointment.show', $refund->appointment_id),
            ])
            ->filter(fn (array $item) => $filters['waiting_on'] === 'all' || $item['waitingOn'] === $filters['waiting_on'])
            ->values()
            ->all();

        $rescheduleRequests = AppointmentRescheduleRequest::query()
            ->whereIn('status', AppointmentWorkflowStatus::activeRequestStatuses())
            ->with(['appointment.user:id,name', 'appointment.expert.user:id,name'])
            ->when($filters['type'] !== 'all' && $filters['type'] !== 'reschedule', fn ($query) => $query->whereRaw('1 = 0'))
            ->when($filters['sla'] !== 'all', fn ($query) => $this->applySlaFilter($query, $filters['sla']))
            ->latest()
            ->limit(25)
            ->get()
            ->map(function (AppointmentRescheduleRequest $reschedule) {
                $waitingOn = $reschedule->requested_by_role === 'user' ? 'expert' : 'user';

                return [
                    'id' => $reschedule->id,
                    'appointmentId' => $reschedule->appointment_id,
                    'type' => 'reschedule',
                    'title' => 'Pengajuan Jadwal Ulang',
                    'statusLabel' => ucfirst($reschedule->status),
                    'currentSchedule' => $reschedule->appointment?->appointment_date ? $reschedule->appointment->appointment_date.' '.$reschedule->appointment->start_time : '-',
                    'requestedSchedule' => $reschedule->requested_appointment_date.' '.$reschedule->requested_start_time,
                    'reason' => $reschedule->reason,
                    'description' => $reschedule->reason,
                    'status' => $reschedule->status,
                    'waitingOn' => $waitingOn,
                    'waitingOnLabel' => $waitingOn === 'expert' ? 'Menunggu expert' : 'Menunggu user',
                    'createdAt' => $reschedule->created_at?->toISOString(),
                    'userName' => $reschedule->appointment?->user?->name,
                    'clientName' => $reschedule->appointment?->user?->name,
                    'expertName' => $reschedule->appointment?->expert?->user?->name,
                    'latestNote' => null,
                    'slaState' => $this->calculateSlaStatus($reschedule->created_at),
                    'slaStatus' => $this->calculateSlaStatus($reschedule->created_at),
                    'bookingUrl' => route('admin.appointment.show', $reschedule->appointment_id),
                ];
            })
            ->filter(fn (array $item) => $filters['waiting_on'] === 'all' || $item['waitingOn'] === $filters['waiting_on'])
            ->values()
            ->all();

        return [
            'filters' => $filters,
            'supportCases' => $supportCases,
            'refundRequests' => $refundRequests,
            'rescheduleRequests' => $rescheduleRequests,
        ];
    }

    /**
     * @param  Builder<AppointmentSupportCase>|Builder<AppointmentRefundRequest>|Builder<AppointmentRescheduleRequest>  $query
     */
    private function applySlaFilter(Builder $query, string $sla): void
    {
        $now = now();

        match ($sla) {
            'normal' => $query->where('created_at', '>=', $now->copy()->subHours(24)),
            'urgent' => $query->where('created_at', '<', $now->copy()->subHours(24))
                ->where('created_at', '>=', $now->copy()->subHours(48)),
            'overdue' => $query->where('created_at', '<', $now->copy()->subHours(48)),
            default => null,
        };
    }

    private function calculateSlaStatus(?Carbon $createdAt): string
    {
        if ($createdAt === null) {
            return 'normal';
        }

        $hours = (int) $createdAt->diffInHours(now());

        return match (true) {
            $hours >= 48 => 'overdue',
            $hours >= 24 => 'urgent',
            default => 'normal',
        };
    }
}
