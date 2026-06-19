<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ChatbotHelpQuestionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'question' => $this->question,
            'answer' => $this->answer,
            'steps' => $this->steps ?? [],
            'cta' => $this->cta_route_name !== null ? [
                'label' => $this->cta_label,
                'routeName' => $this->cta_route_name,
            ] : null,
        ];
    }
}
