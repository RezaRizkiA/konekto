<?php

declare(strict_types=1);

namespace App\Http\Resources\Expert;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ExpertDashboardRecentAppointmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => 'BK-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT),
            'user_name' => $this->user?->name ?? 'User Konekto',
            'user_avatar' => $this->user?->avatar
                ? "/storage/{$this->user->avatar}"
                : null,
            'skill' => $this->skill?->name ?? 'Konsultasi Umum',
            'title' => $this->title,
            'appointment_date' => $this->appointment_date?->translatedFormat('d M Y'),
            'start_time' => $this->start_time
                ? str($this->start_time)->substr(0, 5)->toString()
                : '',
            'end_time' => $this->end_time
                ? str($this->end_time)->substr(0, 5)->toString()
                : '',
            'status' => $this->status?->value,
            'status_label' => $this->status?->label() ?? 'Status belum tersedia',
            'price' => $this->price,
            'created_at' => $this->created_at?->diffForHumans(),
            'detail_url' => route('bookings.show', ['appointment' => $this->id], false),
        ];
    }
}
