<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class IndexOperationsAdminsRequest extends FormRequest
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
            'deleted' => ['nullable', Rule::in(['without', 'with', 'only'])],
        ];
    }

    /**
     * @return array{search: string|null, deleted: string}
     */
    public function filters(): array
    {
        $validated = $this->validated();
        $search = isset($validated['search']) ? trim((string) $validated['search']) : '';

        return [
            'search' => $search !== '' ? $search : null,
            'deleted' => $validated['deleted'] ?? 'without',
        ];
    }
}
