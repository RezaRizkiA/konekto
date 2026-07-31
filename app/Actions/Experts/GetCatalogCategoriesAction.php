<?php

declare(strict_types=1);

namespace App\Actions\Experts;

use App\Enums\ExpertStatus;
use App\Models\Category;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

final class GetCatalogCategoriesAction
{
    /**
     * @return array{categories: EloquentCollection<int, Category>, categoriesData: array{categories: array<int, array{label: string, slug: string, subcategories: array<int, array{label: string, slug: string, skills: array<int, array{label: string, slug: string}>}>|null}>}}
     */
    public function handle(): array
    {
        $categories = $this->getCategories();
        $categoriesData = $this->resolveCategoriesData($categories);

        return compact('categories', 'categoriesData');
    }

    /**
     * @return EloquentCollection<int, Category>
     */
    private function getCategories(): EloquentCollection
    {
        return Category::query()
            ->active()
            ->ordered()
            ->with([
                'subCategories' => fn ($query) => $query
                    ->active()
                    ->orderBy('display_order')
                    ->with([
                        'skills' => fn ($skillQuery) => $skillQuery
                            ->active()
                            ->with([
                                'experts' => function ($expertQuery): void {
                                    $expertQuery
                                        ->where('status', ExpertStatus::Approved)
                                        ->with([
                                            'user:id,name,avatar',
                                            'skills.subCategory',
                                            'availabilities',
                                            'consultationPackages' => fn ($packageQuery) => $packageQuery
                                                ->active()
                                                ->ordered(),
                                        ]);
                                },
                            ]),
                    ]),
            ])
            ->get();
    }

    /**
     * @param  EloquentCollection<int, Category>  $categories
     * @return array{categories: array<int, array{label: string, slug: string, subcategories: array<int, array{label: string, slug: string, skills: array<int, array{label: string, slug: string}>}>|null}>}
     */
    private function resolveCategoriesData(EloquentCollection $categories): array
    {
        $categoriesData = [
            'categories' => [
                [
                    'label' => 'All Expert',
                    'slug' => 'all',
                    'subcategories' => null,
                ],
            ],
        ];

        foreach ($categories as $category) {
            $subCategories = [];

            foreach ($category->subCategories as $subCategory) {
                $skills = $subCategory->skills
                    ->map(fn ($skill): array => [
                        'label' => $skill->name,
                        'slug' => $skill->slug,
                    ])
                    ->values()
                    ->toArray();

                if ($skills !== []) {
                    $subCategories[] = [
                        'label' => $subCategory->name,
                        'slug' => $subCategory->slug,
                        'skills' => $skills,
                    ];
                }
            }

            $categoriesData['categories'][] = [
                'label' => $category->name,
                'slug' => $category->slug,
                'subcategories' => $subCategories === [] ? null : $subCategories,
            ];
        }

        return $categoriesData;
    }
}
