<?php

declare(strict_types=1);

namespace App\Http\Requests\Expert;

use App\Rules\ExpertSelectedSubCategory;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateConsultationPackageRequest extends FormRequest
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
        $expert = $this->user()->expert()->firstOrFail();

        return [
            'name' => ['required', 'string', 'max:150'],
            'subcategory_id' => [
                'nullable',
                'integer',
                'exists:sub_categories,id',
                new ExpertSelectedSubCategory($expert->id),
            ],
            'description' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $plainText = trim(html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    $length    = mb_strlen($plainText);

                    if ($length < 10) {
                        $fail('Deskripsi paket minimal 10 karakter.');
                    }

                    if ($length > 1000) {
                        $fail('Deskripsi paket maksimal 1000 karakter.');
                    }
                },
            ],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:480'],
            'price' => ['required', 'numeric', 'min:10000', 'max:100000000'],
            'pre_consultation_questions' => ['nullable', 'array'],
            'pre_consultation_questions.*' => ['required', 'string', 'max:255'],
            'is_active' => ['boolean'],
            'sort_order' => ['integer', 'min:0'],
        ];
    }

    /**
     * Get the custom validation error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama paket wajib diisi.',
            'name.string' => 'Nama paket harus berupa teks.',
            'name.max' => 'Nama paket maksimal 150 karakter.',
            'subcategory_id.integer' => 'Subkategori tidak valid.',
            'subcategory_id.exists' => 'Subkategori tidak valid.',
            'description.required' => 'Deskripsi paket wajib diisi.',
            'duration_minutes.required' => 'Durasi sesi wajib diisi.',
            'duration_minutes.integer' => 'Durasi sesi harus berupa angka.',
            'duration_minutes.min' => 'Durasi sesi minimal 15 menit.',
            'duration_minutes.max' => 'Durasi sesi maksimal 480 menit.',
            'price.required' => 'Harga paket wajib diisi.',
            'price.numeric' => 'Harga paket harus berupa angka.',
            'price.min' => 'Harga paket minimal Rp10.000.',
            'price.max' => 'Harga paket maksimal Rp100.000.000.',
            'pre_consultation_questions.*.max' => 'Pertanyaan pra-konsultasi maksimal 255 karakter.',
            'is_active.boolean' => 'Status aktif paket tidak valid.',
            'sort_order.integer' => 'Urutan paket tidak valid.',
            'sort_order.min' => 'Urutan paket tidak valid.',
        ];
    }

    /**
     * Get the validated data from the request.
     */
    public function validated($key = null, $default = null): array
    {
        $validated = parent::validated($key, $default);

        if (isset($validated['duration_minutes'])) {
            $validated['duration_minutes'] = (int) $validated['duration_minutes'];
        }

        return $validated;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('is_active')) {
            $this->merge([
                'is_active' => $this->boolean('is_active'),
            ]);
        }

        if ($this->has('description')) {
            $this->merge([
                'description' => clean((string) $this->input('description'), 'package_description'),
            ]);
        }
    }
}
