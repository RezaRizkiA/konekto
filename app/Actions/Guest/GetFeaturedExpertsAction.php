<?php

declare(strict_types=1);

namespace App\Actions\Guest;

use App\Enums\ExpertStatus;
use App\Models\Category;
use App\Models\Expert;
use App\Http\Resources\Expert\ExpertCardResource;

final class GetFeaturedExpertsAction
{
    /**
     * @return array<int, array{
     *     category: string,
     *     categorySlug: string,
     *     experts: array<int, array<string, mixed>>,
     * }>
     */
    public function handle(): array
    {
        $categories = Category::query()
            ->active()
            ->ordered()
            ->select(['id', 'name', 'slug'])
            ->get();

        return $categories
            ->map(function (Category $category): ?array {
                $experts = Expert::query()
                    ->where('status', ExpertStatus::Approved)
                    ->whereHas('skills.subCategory.category', fn($q) => $q->where('id', $category->id))
                    ->with([
                        'user:id,name,avatar',
                        'consultationPackages' => fn($q) => $q
                            ->active()
                            ->ordered()
                            ->select(['id', 'expert_id', 'price', 'is_active', 'sort_order']),
                        'skills.subCategory.category:id,name,slug',
                    ])
                    ->orderByDesc('rating')
                    ->limit(3)
                    ->get();

                if ($experts->isEmpty()) {
                    return null;
                }

                return [
                    'category' => $category->name,
                    'categorySlug' => $category->slug,
                    'experts' => ExpertCardResource::collection($experts)->resolve(),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }
}
