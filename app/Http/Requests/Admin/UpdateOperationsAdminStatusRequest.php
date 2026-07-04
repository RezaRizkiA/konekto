<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\UserStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateOperationsAdminStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') === true
            && $this->user()?->can('users.update') === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(UserStatus::class)],
            'reason' => [
                Rule::requiredIf(fn (): bool => in_array($this->input('status'), [
                    UserStatus::Inactive->value,
                    UserStatus::Suspended->value,
                    UserStatus::Banned->value,
                ], true)),
                'nullable',
                'string',
                'max:500',
            ],
        ];
    }

    public function status(): UserStatus
    {
        return UserStatus::from((string) $this->validated('status'));
    }

    public function reason(): ?string
    {
        $reason = $this->validated('reason');

        return is_string($reason) && trim($reason) !== '' ? trim($reason) : null;
    }
}
