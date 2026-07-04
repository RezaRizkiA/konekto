<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateOperationsAdminRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'timezone' => ['required', 'string', 'max:50'],
            'locale' => ['required', Rule::in(['id', 'en'])],
        ];
    }

    /**
     * @return array{name: string, phone: string|null, timezone: string, locale: string}
     */
    public function payload(): array
    {
        $validated = $this->validated();
        $phone = isset($validated['phone']) ? trim((string) $validated['phone']) : '';

        return [
            'name' => trim((string) $validated['name']),
            'phone' => $phone !== '' ? $phone : null,
            'timezone' => trim((string) $validated['timezone']),
            'locale' => (string) $validated['locale'],
        ];
    }
}
