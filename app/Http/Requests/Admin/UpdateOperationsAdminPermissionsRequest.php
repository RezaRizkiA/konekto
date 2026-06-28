<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Actions\Admin\GetAdminManagementDataAction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateOperationsAdminPermissionsRequest extends FormRequest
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
        $allowedPermissions = app(GetAdminManagementDataAction::class)
            ->delegableOperationsAdminPermissions()
            ->pluck('name')
            ->all();

        return [
            'permissions' => ['array'],
            'permissions.*' => ['string', Rule::in($allowedPermissions)],
        ];
    }
}
