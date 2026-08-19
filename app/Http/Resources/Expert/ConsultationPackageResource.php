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
            'expertId' => $this->expert_id,
            'subcategoryId' => $this->subcategory_id,
            'subcategoryName' => $this->subCategory?->name,
            'name' => $this->name,
            'description' => $this->description,
            'durationMinutes' => $this->duration_minutes,
            'price' => (float) $this->price,
            'formattedPrice' => $this->formatted_price,
            'preConsultationQuestions' => $this->pre_consultation_questions ?? [],
            'isActive' => (bool) $this->is_active,
            'sortOrder' => (int) $this->sort_order,
        ];
    }
}
