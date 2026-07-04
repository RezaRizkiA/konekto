<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;

final class UpdateRolePermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') === true
            && $this->user()?->can('roles.update') === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $allPermissions = Permission::query()
            ->where('guard_name', 'web')
            ->pluck('name')
            ->all();

        return [
            'permissions' => ['array'],
            'permissions.*' => ['string', Rule::in($allPermissions)],
        ];
    }
}
