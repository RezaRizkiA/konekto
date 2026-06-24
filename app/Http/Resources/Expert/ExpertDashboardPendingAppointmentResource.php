<?php

declare(strict_types=1);

namespace App\Http\Resources\Expert;

use App\Support\AppointmentSessionWindow;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ExpertDashboardPendingAppointmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $sessionWindow = AppointmentSessionWindow::for($this->resource);

        return [
            'id' => $this->id,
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
            'price' => $this->price,
            'created_at' => $this->created_at?->diffForHumans(),
            'expert_response_state' => $sessionWindow->expertResponseState($this->status),
            'detail_url' => route('bookings.show', ['appointment' => $this->id], false),
            'chat_url' => route('bookings.show', ['appointment' => $this->id], false).'#appointment-chat',
        ];
    }
}
