<?php

declare(strict_types=1);

namespace App\Http\Resources\Booking;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class BookingShowResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status?->value,
            'type' => $this->type?->value,
            'appointmentDate' => $this->appointment_date?->format('Y-m-d'),
            'startTime' => $this->start_time,
            'endTime' => $this->end_time,
            'durationMinutes' => $this->duration_minutes,
            'durationLabel' => $this->duration_minutes >= 60
              ? ((int) ($this->duration_minutes / 60)).' Jam'
              : $this->duration_minutes.' Menit',
            'price' => (float) $this->price,
            'formattedPrice' => 'Rp '.number_format((float) $this->price, 0, ',', '.'),
            'currency' => $this->currency,
            'notes' => $this->notes,
            'meetingLink' => $this->meeting_link,
            'meetingPlatform' => $this->meeting_platform,
            'package' => $this->consultationPackage ? [
                'id' => $this->consultationPackage->id,
                'name' => $this->consultationPackage->name,
                'key' => $this->consultationPackage->key,
                'difficultyLevel' => $this->consultationPackage->difficulty_level?->value,
            ] : null,
            'expert' => [
                'id' => $this->expert?->id,
                'slug' => $this->expert?->slug,
                'name' => $this->expert?->user?->name,
                'avatar' => $this->expert?->user?->avatar,
                'profession' => $this->expert?->profession,
            ],
            'user' => [
                'id' => $this->user?->id,
                'name' => $this->user?->name,
                'avatar' => $this->user?->avatar,
            ],
        ];
    }
}
