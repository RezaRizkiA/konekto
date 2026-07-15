<?php

declare(strict_types=1);

namespace App\Http\Requests\Expert;

use App\Enums\PackageTier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
        $package = $this->route('package');

        return [
            'name' => ['required', 'string', 'max:100'],
            'subcategory_id' => ['nullable', 'integer', 'exists:sub_categories,id'],
            'tier' => [
                'required',
                Rule::enum(PackageTier::class),
                Rule::unique('consultation_packages', 'tier')
                    ->ignore($package->id)
                    ->where('expert_id', $expert->id)
                    ->where('subcategory_id', $this->input('subcategory_id'))
                    ->whereNull('deleted_at'),
            ],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'duration_minutes' => ['nullable', 'integer', 'min:15'],
            'price' => ['required', 'numeric', 'min:0'],
            'features' => ['nullable', 'array'],
            'features.*' => ['string', 'max:255'],
            'revisions_count' => ['nullable', 'integer', 'min:0'],
            'deliverables' => ['nullable', 'array'],
            'deliverables.*' => ['string', 'max:255'],
            'follow_up_days' => ['nullable', 'integer', 'min:0'],
            'pre_consultation_questions' => ['nullable', 'array'],
            'pre_consultation_questions.*' => ['string', 'max:255'],
            'is_popular' => ['boolean'],
            'sort_order' => ['integer', 'min:0'],
        ];
    }

    /**
     * Get the validated data from the request.
     */
    public function validated($key = null, $default = null): array
    {
        $validated = parent::validated($key, $default);
        $package = $this->route('package');

        $validated['duration_minutes'] = $validated['duration_minutes'] ?? ($package->duration_minutes ?? 60);

        return $validated;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if (!$this->has('subcategory_id')) {
            $expert = $this->user()->expert()->first();
            $subcategoryId = null;
            if ($expert) {
                $subcategoryId = $expert->skills()
                    ->with('subCategory')
                    ->get()
                    ->map(fn ($skill) => $skill->sub_category_id)
                    ->filter()
                    ->first();
            }

            if (!$subcategoryId) {
                $subcategoryId = \App\Models\SubCategory::value('id');
            }

            if ($subcategoryId) {
                $this->merge(['subcategory_id' => $subcategoryId]);
            }
        }

        if (!$this->has('tier')) {
            if ($this->has('difficulty_level')) {
                $this->merge(['tier' => $this->input('difficulty_level')]);
            } elseif ($this->has('key')) {
                $this->merge(['tier' => $this->input('key')]);
            }
        }

        $this->merge([
            'is_popular' => $this->boolean('is_popular'),
        ]);
    }
}
