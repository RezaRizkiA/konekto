<?php

declare(strict_types=1);

namespace App\Actions\Experts;

use App\Models\Skill;
use Illuminate\Http\Request;

final class ResolveExpertIndexFiltersAction
{
    private const PRICE_FILTERS = [
        'under_500k',
        '500k_1m',
        'over_1m',
    ];

    /**
     * @return array{category: string|null, subcategory: string|null, skills: array<int, string>, sort: string, search: string|null, min_rating: float|null, price: string|null, available: string|null}
     */
    public function handle(Request $request, ?string $routeCategory = null, ?string $routeSubcategory = null): array
    {
        $categoryFilter = $request->route('category') ?? $routeCategory ?? $request->query('category');
        $subcategoryFilter = $request->route('subcategory') ?? $routeSubcategory ?? $request->query('subcategory');
        $skillsFilter = $this->resolveSkillsFilter($request->query('skills'));
        $sortFilter = (string) $request->query('sort', 'recommended');
        $searchFilter = $this->resolveSearchFilter($request->query('search'));
        $minRatingFilter = $this->resolveMinRatingFilter($request->query('min_rating'));
        $priceFilter = $this->resolvePriceFilter($request->query('price'));
        $availableFilter = $this->resolveAvailableFilter($request->query('available'));
        $categoryFilter = is_string($categoryFilter) ? $categoryFilter : null;
        $subcategoryFilter = is_string($subcategoryFilter) ? $subcategoryFilter : null;

        return [
            'category' => $categoryFilter,
            'subcategory' => $subcategoryFilter,
            'skills' => $skillsFilter,
            'sort' => $sortFilter,
            'search' => $searchFilter,
            'min_rating' => $minRatingFilter,
            'price' => $priceFilter,
            'available' => $availableFilter,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function resolveSkillsFilter(mixed $skills): array
    {
        if (is_string($skills)) {
            $skillSlugs = collect(explode(',', $skills))
                ->map(fn (string $skill): string => trim($skill))
                ->filter()
                ->unique()
                ->values()
                ->toArray();
        } elseif (is_array($skills)) {
            $skillSlugs = collect($skills)
                ->filter(fn (mixed $skill): bool => is_string($skill) && trim($skill) !== '')
                ->map(fn (string $skill): string => trim($skill))
                ->unique()
                ->values()
                ->toArray();
        } else {
            return [];
        }

        if ($skillSlugs === []) {
            return [];
        }

        return Skill::query()
            ->active()
            ->whereIn('slug', $skillSlugs)
            ->pluck('slug')
            ->values()
            ->toArray();
    }

    private function resolveSearchFilter(mixed $search): ?string
    {
        if (! is_string($search)) {
            return null;
        }

        $search = trim($search);

        return $search === '' ? null : $search;
    }

    private function resolveMinRatingFilter(mixed $minRating): ?float
    {
        if (! is_numeric($minRating)) {
            return null;
        }

        return (float) $minRating >= 4.0 ? 4.0 : null;
    }

    private function resolvePriceFilter(mixed $price): ?string
    {
        if (! is_string($price)) {
            return null;
        }

        return in_array($price, self::PRICE_FILTERS, true) ? $price : null;
    }

    private function resolveAvailableFilter(mixed $available): ?string
    {
        if (! is_string($available)) {
            return null;
        }

        if ($available === 'today') {
            return 'today';
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}(,\d{4}-\d{2}-\d{2})?$/', $available)) {
            return $available;
        }

        return null;
    }
}
