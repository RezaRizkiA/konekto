<?php

declare(strict_types=1);

namespace App\Actions\Experts;

use App\Enums\ExpertStatus;
use App\Http\Resources\Expert\ExpertCardResource;
use App\Models\Category;
use App\Models\Expert;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

final class GetExpertIndexDataAction
{
  /**
   * @return array<string, mixed>
   */
  public function handle(Request $request): array
  {
    $categories = $this->getCategories();

    $categoryFilter = $request->query('category');
    $subcategoryFilter = $request->query('subcategory');
    $skillsFilter = $this->resolveSkillsFilter($request->query('skills'));
    $sortFilter = (string) $request->query('sort', 'recommended');

    return [
      'auth' => [
        'user' => $this->resolveAuthUser(),
      ],
      'experts' => $this->resolveExpertsByCategory(
        categories: $categories,
        categoryFilter: is_string($categoryFilter) ? $categoryFilter : null,
        subcategoryFilter: is_string($subcategoryFilter) ? $subcategoryFilter : null,
        skillsFilter: $skillsFilter,
        sortFilter: $sortFilter,
      ),
      'categoriesData' => $this->resolveCategoriesData($categories),
      'filters' => [
        'category' => is_string($categoryFilter) ? $categoryFilter : null,
        'subcategory' => is_string($subcategoryFilter) ? $subcategoryFilter : null,
        'skills' => $skillsFilter,
        'sort' => $sortFilter,
      ],
    ];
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
        'subCategories.skills.experts' => function ($query): void {
          $query
            ->where('status', ExpertStatus::Approved)
            ->with([
              'user:id,name,avatar',
              'skills.subCategory',
              'consultationPackages' => fn($packageQuery) => $packageQuery
                ->active()
                ->ordered(),
            ]);
        },
      ])
      ->get();
  }

  /**
   * @return array<string, mixed>|null
   */
  private function resolveAuthUser(): ?array
  {
    $user = Auth::user();

    if ($user === null) {
      return null;
    }

    return [
      'id' => $user->id,
      'name' => $user->name,
      'email' => $user->email,
      'avatar' => $user->avatar,
    ];
  }

  /**
   * @param mixed $skills
   * @return array<int, string>
   */
  private function resolveSkillsFilter(mixed $skills): array
  {
    if (is_string($skills)) {
      return collect(explode(',', $skills))
        ->map(fn(string $skill): string => trim($skill))
        ->filter()
        ->values()
        ->toArray();
    }

    if (is_array($skills)) {
      return collect($skills)
        ->filter(fn(mixed $skill): bool => is_string($skill) && trim($skill) !== '')
        ->map(fn(string $skill): string => trim($skill))
        ->values()
        ->toArray();
    }

    return [];
  }

  /**
   * @param EloquentCollection<int, Category> $categories
   * @param array<int, string> $skillsFilter
   * @return Collection<int, array<string, mixed>>
   */
  private function resolveExpertsByCategory(
    EloquentCollection $categories,
    ?string $categoryFilter,
    ?string $subcategoryFilter,
    array $skillsFilter,
    string $sortFilter,
  ): Collection {
    return $categories
      ->map(function (Category $category) use ($categoryFilter, $subcategoryFilter, $skillsFilter, $sortFilter): ?array {
        if ($categoryFilter !== null && $categoryFilter !== 'All Expert' && $category->name !== $categoryFilter) {
          return null;
        }

        $experts = $category->subCategories
          ->flatMap(function ($subCategory) use ($subcategoryFilter, $skillsFilter): Collection {
            if ($subcategoryFilter !== null && $subCategory->name !== $subcategoryFilter) {
              return collect();
            }

            return $subCategory->skills->flatMap(function ($skill) use ($skillsFilter): Collection {
              if ($skillsFilter !== [] && ! in_array($skill->name, $skillsFilter, true)) {
                return collect();
              }

              return $skill->experts;
            });
          })
          ->unique('id')
          ->values();

        $experts = $this->sortExperts($experts, $sortFilter);

        if ($experts->isEmpty()) {
          return null;
        }

        return [
          'category' => $category->name,
          'experts' => ExpertCardResource::collection($experts)->resolve(),
        ];
      })
      ->filter()
      ->values();
  }

  /**
   * @param Collection<int, Expert> $experts
   * @return Collection<int, Expert>
   */
  private function sortExperts(Collection $experts, string $sortFilter): Collection
  {
    return match ($sortFilter) {
      'price_high_low' => $experts
        ->sortByDesc(fn(Expert $expert): float => (float) ($expert->consultationPackages->min('price') ?? 0))
        ->values(),

      'price_low_high' => $experts
        ->sortBy(fn(Expert $expert): float => (float) ($expert->consultationPackages->min('price') ?? PHP_FLOAT_MAX))
        ->values(),

      'highest_ratings' => $experts
        ->sortByDesc(fn(Expert $expert): float => (float) ($expert->rating ?? 0))
        ->values(),

      'most_reviewed' => $experts
        ->sortByDesc(fn(Expert $expert): int => (int) ($expert->total_reviews ?? 0))
        ->values(),

      default => $experts->values(),
    };
  }

  /**
   * @param EloquentCollection<int, Category> $categories
   * @return array<string, array<string, array<int, string>>|null>
   */
  private function resolveCategoriesData(EloquentCollection $categories): array
  {
    $categoriesData = [
      'All Expert' => null,
    ];

    foreach ($categories as $category) {
      $subCategories = [];

      foreach ($category->subCategories as $subCategory) {
        $skills = $subCategory->skills
          ->pluck('name')
          ->values()
          ->toArray();

        if ($skills !== []) {
          $subCategories[$subCategory->name] = $skills;
        }
      }

      $categoriesData[$category->name] = $subCategories === [] ? null : $subCategories;
    }

    return $categoriesData;
  }
}
