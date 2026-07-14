<?php

declare(strict_types=1);

namespace App\Http\Requests\Expert;

use Illuminate\Foundation\Http\FormRequest;

final class ManageConsultationPackageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $expert = $this->user()->expert()->first();
        if (!$expert) {
            return false;
        }

        $package = $this->route('package');
        return $package && $package->expert_id === $expert->id;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }
}
