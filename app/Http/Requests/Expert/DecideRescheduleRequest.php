<?php

declare(strict_types=1);

namespace App\Http\Requests\Expert;

use Illuminate\Foundation\Http\FormRequest;

final class DecideRescheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('expert') === true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
