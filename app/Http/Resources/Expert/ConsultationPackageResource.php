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
            'tier' => $this->tier?->value,
            'name' => $this->name,
            'subtitle' => $this->subtitle,
            'description' => $this->description,
            'durationMinutes' => $this->duration_minutes,
            'tierLabel' => $this->tier?->label(),
            'tierDescription' => $this->tier?->description(),
            'tierColor' => $this->tier?->color(),
            // Aliases for compatibility
            'key' => $this->tier?->value,
            'difficultyLevel' => $this->tier?->value,
            'difficultyLabel' => $this->tier?->label(),
            'difficultyDescription' => $this->tier?->description(),
            'difficultyColor' => $this->tier?->color(),
            'price' => (float) $this->price,
            'formattedPrice' => $this->formatted_price,
            'features' => $this->features ?? [],
            'revisionsCount' => (int) $this->revisions_count,
            'deliverables' => $this->deliverables ?? [],
            'followUpDays' => (int) $this->follow_up_days,
            'subcategoryId' => $this->subcategory_id,
            'subcategoryName' => $this->subCategory?->name,
            'preConsultationQuestions' => $this->pre_consultation_questions ?? [],
            'isPopular' => $this->is_popular,
            'popular' => $this->is_popular,
            'sortOrder' => $this->sort_order,
            'isActive' => $this->is_active,
        ];
    }
}
