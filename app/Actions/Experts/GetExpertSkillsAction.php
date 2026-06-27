<?php

declare(strict_types=1);

namespace App\Actions\Experts;

use App\Models\Category;
use App\Models\Expert;

final readonly class GetExpertSkillsAction
{
    /**
     * Get categories with skills and expert's selected skill IDs.
     *
     * @return array{categories: \Illuminate\Database\Eloquent\Collection, selected_skill_ids: array<int, int>}
     */
    public function handle(Expert $expert): array
    {
        $categories = Category::with('subCategories.skills')->get();
        $selectedIds = $expert->skills()->pluck('skills.id')->toArray();

        return [
            'categories' => $categories,
            'selected_skill_ids' => $selectedIds,
        ];
    }
}
