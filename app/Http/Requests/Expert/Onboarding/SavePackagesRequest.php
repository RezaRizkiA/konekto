<?php

declare(strict_types=1);

namespace App\Http\Requests\Expert\Onboarding;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Illuminate\Validation\Rule;

final class SavePackagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'packages'              => ['required', 'array', 'size:3'],
            'packages.*.key'        => ['required', 'string', Rule::in(['basic', 'standard', 'advanced'])],
            'packages.*.is_active'  => ['required', 'boolean'],
            'packages.*.price'      => ['required_if:packages.*.is_active,true', 'nullable', 'numeric', 'min:50000'],
            'packages.*.features'   => ['nullable', 'array', 'max:10'],
            'packages.*.features.*' => ['string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'packages.required'          => 'Data paket konsultasi wajib diisi.',
            'packages.size'              => 'Harus ada tepat 3 paket konsultasi.',
            'packages.*.key.required'    => 'Kunci paket wajib diisi.',
            'packages.*.key.in'          => 'Kunci paket tidak valid.',
            'packages.*.is_active.required' => 'Status aktif paket wajib diisi.',
            'packages.*.price.required_if'  => 'Harga paket wajib diisi jika paket aktif.',
            'packages.*.price.numeric'   => 'Harga paket harus berupa angka.',
            'packages.*.price.min'       => 'Harga paket minimal Rp 50.000.',
            'packages.*.features.max'    => 'Maksimal 10 fitur per paket.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $hasActivePackage = collect($this->input('packages', []))
                ->contains(fn (mixed $package): bool => is_array($package) && (bool) ($package['is_active'] ?? false));

            if (! $hasActivePackage) {
                $validator->errors()->add('packages', 'Aktifkan minimal satu paket konsultasi.');
            }
        });
    }
}
