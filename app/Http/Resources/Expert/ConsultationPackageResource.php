<?php

declare(strict_types=1);

namespace App\Http\Resources\Expert;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ConsultationPackageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'key' => $this->key,
            'name' => $this->name,
            'subtitle' => $this->subtitle,
            'description' => $this->description,
            'difficultyLevel' => $this->difficulty_level?->value,
            'difficultyLabel' => $this->difficulty_level?->label(),
            'duration' => $this->duration_label,
            'durationMinutes' => $this->duration_minutes,
            'price' => (float) $this->price,
            'formattedPrice' => $this->formatted_price,
            'features' => $this->features ?? [],
            'popular' => $this->is_popular,
        ];
    }
}
