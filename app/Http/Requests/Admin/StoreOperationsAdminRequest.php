<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Actions\Admin\GetAdminManagementDataAction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

final class StoreOperationsAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') === true
            && $this->user()?->can('users.create') === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $allowedPermissions = app(GetAdminManagementDataAction::class)
            ->delegableOperationsAdminPermissions()
            ->pluck('name')
            ->all();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', Password::min(8)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($allowedPermissions)],
        ];
    }

    /**
     * @return array{name: string, email: string, password: string, permissions: string[]}
     */
    public function payload(): array
    {
        $validated = $this->validated();

        return [
            'name' => trim((string) $validated['name']),
            'email' => trim((string) $validated['email']),
            'password' => (string) $validated['password'],
            'permissions' => $validated['permissions'] ?? [],
        ];
    }
}
