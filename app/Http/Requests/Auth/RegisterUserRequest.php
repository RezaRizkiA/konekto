<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

final class RegisterUserRequest extends AbstractRegistrationRequest
{
    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'redirect_to' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'redirect_to.max' => 'The redirect URL is too long.',
        ];
    }
}