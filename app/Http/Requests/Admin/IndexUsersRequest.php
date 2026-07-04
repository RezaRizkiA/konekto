<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\UserStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class IndexUsersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') === true
            && $this->user()?->can('users.view') === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::enum(UserStatus::class)],
            'email_verified' => ['nullable', Rule::in(['verified', 'unverified'])],
            'deleted' => ['nullable', Rule::in(['without', 'with', 'only'])],
            'registered_from' => ['nullable', 'date'],
            'registered_to' => ['nullable', 'date', 'after_or_equal:registered_from'],
        ];
    }

    /**
     * @return array{
     *     search: string|null,
     *     status: string|null,
     *     email_verified: string|null,
     *     deleted: string,
     *     registered_from: string|null,
     *     registered_to: string|null
     * }
     */
    public function filters(): array
    {
        $validated = $this->validated();
        $search = isset($validated['search']) ? trim((string) $validated['search']) : '';

        return [
            'search' => $search !== '' ? $search : null,
            'status' => $validated['status'] ?? null,
            'email_verified' => $validated['email_verified'] ?? null,
            'deleted' => $validated['deleted'] ?? 'without',
            'registered_from' => $validated['registered_from'] ?? null,
            'registered_to' => $validated['registered_to'] ?? null,
        ];
    }
}
