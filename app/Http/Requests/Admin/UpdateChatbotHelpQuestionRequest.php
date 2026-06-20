<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Support\ChatbotHelpCta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateChatbotHelpQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'chatbot_help_category_id' => ['required', 'integer', 'exists:chatbot_help_categories,id'],
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:5000'],
            'steps' => ['nullable', 'array'],
            'steps.*' => ['required', 'string', 'max:500'],
            'cta_label' => ['nullable', 'required_with:cta_route_name', 'string', 'max:80'],
            'cta_route_name' => ['nullable', 'required_with:cta_label', Rule::in(ChatbotHelpCta::allowedRoutes())],
            'cta_route_params' => ['prohibited'],
            'cta_url' => ['prohibited'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
