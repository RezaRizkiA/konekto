<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\Skill;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class SkillsWithinSingleCategory implements ValidationRule
{
    /**
     * @param array<int, mixed> $value
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_array($value)) {
            return;
        }

        $skillIds = collect($value)
            ->filter(fn (mixed $id): bool => is_numeric($id))
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values();

        if ($skillIds->isEmpty()) {
            return;
        }

        $skills = Skill::query()
            ->with('subCategory:id,category_id')
            ->whereIn('id', $skillIds)
            ->get(['id', 'sub_category_id']);

        if ($skills->count() !== $skillIds->count()) {
            return;
        }

        $categoryCount = $skills
            ->pluck('subCategory.category_id')
            ->filter()
            ->unique()
            ->count();

        if ($categoryCount > 1) {
            $fail('Pilih keahlian dari satu kategori layanan utama saja.');
        }
    }
}
