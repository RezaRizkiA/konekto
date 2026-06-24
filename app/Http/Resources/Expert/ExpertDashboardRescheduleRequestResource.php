<?php

declare(strict_types=1);

namespace App\Http\Resources\Expert;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ExpertDashboardRescheduleRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'appointment_id' => $this->appointment_id,
            'user_name' => $this->appointment?->user?->name,
            'user_avatar' => $this->appointment?->user?->avatar
                ? "/storage/{$this->appointment->user->avatar}"
                : null,
            'skill' => $this->appointment?->skill?->name ?? 'Konsultasi Umum',
            'title' => $this->appointment?->consultationPackage?->name
                ?? $this->appointment?->title
                ?? 'Konsultasi',
            'current_date' => $this->old_appointment_date?->translatedFormat('d M Y'),
            'current_time' => $this->timeRange($this->old_start_time, $this->old_end_time),
            'requested_date' => $this->requested_appointment_date?->translatedFormat('d M Y'),
            'requested_time' => $this->timeRange(
                $this->requested_start_time,
                $this->requested_end_time,
            ),
            'reason' => $this->reason,
            'detail_url' => route(
                'bookings.show',
                ['appointment' => $this->appointment_id],
                false,
            ),
        ];
    }

    private function timeRange(?string $startTime, ?string $endTime): string
    {
        $start = $startTime ? Carbon::parse($startTime)->format('H:i') : '';
        $end = $endTime ? Carbon::parse($endTime)->format('H:i') : '';

        return trim("{$start} - {$end}", ' -');
    }
}
