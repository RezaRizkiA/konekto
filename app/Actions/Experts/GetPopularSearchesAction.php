<?php

declare(strict_types=1);

namespace App\Actions\Experts;

use App\Enums\ExpertStatus;
use App\Models\Category;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Config;
use Meilisearch\Client as MeilisearchClient;
use Throwable;

/**
 * Reads the most frequent categories and skills from the Meilisearch
 * index and maps them back to human-readable labels.
 *
 * The result is used to render the "Popular Searches" tags in the hero
 * search box. It is a hybrid: the ordering comes from real indexed data
 * (Meilisearch facet counts), while the labels come from the catalog.
 *
 * @return array{categories: array<int, array{label: string, slug: string, count: int}>, skills: array<int, array{label: string, slug: string, count: int}>}
 */
final class GetPopularSearchesAction
{
    /**
     * @param  EloquentCollection<int, Category>  $categories
     * @return array{categories: array<int, array{label: string, slug: string, count: int}>, skills: array<int, array{label: string, slug: string, count: int}>}
     */
    public function handle(EloquentCollection $categories, int $limit = 8): array
    {
        $labels = $this->buildSlugLabelMap($categories);

        try {
            $host = (string) Config::get('scout.meilisearch.host');
            $key = (string) Config::get('scout.meilisearch.key');

            $result = (new MeilisearchClient($host, $key))
                ->index('experts')
                ->search('', [
                    'filter' => 'status = '.ExpertStatus::Approved->value,
                    'facets' => ['category_slugs', 'skill_slugs'],
                    'limit' => 0,
                ]);

            $distribution = $result->getFacetDistribution();
        } catch (Throwable) {
            // Search is unavailable (index missing, Meilisearch down, ...).
            // Fall back to catalog order so the hero still has tags.
            $distribution = [];
        }

        $categoryCounts = $distribution['category_slugs'] ?? [];
        $skillCounts = $distribution['skill_slugs'] ?? [];

        if ($categoryCounts === [] && $skillCounts === []) {
            // Meilisearch returned nothing: keep the feature alive with the
            // taxonomy in display order (zero count marks it as a fallback).
            return $this->fallbackToCatalog($categories, $limit);
        }

        return [
            'categories' => $this->topTags($categoryCounts, $labels, $limit),
            'skills' => $this->topTags($skillCounts, $labels, $limit),
        ];
    }

    /**
     * @param  EloquentCollection<int, Category>  $categories
     * @return array{categories: array<int, array{label: string, slug: string, count: int}>, skills: array<int, array{label: string, slug: string, count: int}>}
     */
    private function fallbackToCatalog(EloquentCollection $categories, int $limit): array
    {
        $categoryTags = [];
        $skillTags = [];

        foreach ($categories as $category) {
            $categoryTags[] = ['label' => $category->name, 'slug' => $category->slug, 'count' => 0];

            foreach ($category->subCategories as $subCategory) {
                foreach ($subCategory->skills as $skill) {
                    $skillTags[] = ['label' => $skill->name, 'slug' => $skill->slug, 'count' => 0];
                }
            }
        }

        return [
            'categories' => array_slice($categoryTags, 0, $limit),
            'skills' => array_slice($skillTags, 0, $limit),
        ];
    }

    /**
     * @param  EloquentCollection<int, Category>  $categories
     * @return array<string, string>
     */
    private function buildSlugLabelMap(EloquentCollection $categories): array
    {
        $map = [];

        foreach ($categories as $category) {
            $map[$category->slug] = $category->name;

            foreach ($category->subCategories as $subCategory) {
                $map[$subCategory->slug] = $subCategory->name;

                foreach ($subCategory->skills as $skill) {
                    $map[$skill->slug] = $skill->name;
                }
            }
        }

        return $map;
    }

    /**
     * @param  array<string, int>  $counts  slug => number of indexed documents
     * @param  array<string, string>  $labels  slug => display label
     * @return array<int, array{label: string, slug: string, count: int}>
     */
    private function topTags(array $counts, array $labels, int $limit): array
    {
        $tags = [];

        arsort($counts);

        foreach (array_slice($counts, 0, $limit, true) as $slug => $count) {
            $tags[] = [
                'label' => $labels[$slug] ?? str_replace('-', ' ', $slug),
                'slug' => $slug,
                'count' => (int) $count,
            ];
        }

        return $tags;
    }
}