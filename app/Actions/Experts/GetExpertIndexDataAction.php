<?php

declare(strict_types=1);

namespace App\Actions\Experts;

use App\Enums\AppointmentStatus;
use App\Enums\AvailabilityStatus;
use App\Enums\ExpertStatus;
use App\Http\Resources\Expert\ExpertCardResource;
use App\Models\Appointment;
use App\Models\Category;
use App\Models\Expert;
use App\Models\Skill;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Laravel\Scout\Builder as ScoutBuilder;
use RuntimeException;

final class GetExpertIndexDataAction
{
    private const PRICE_FILTERS = [
        'under_500k',
        '500k_1m',
        'over_1m',
    ];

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
        $searchFilter = $this->resolveSearchFilter($request->query('search'));
        $minRatingFilter = $this->resolveMinRatingFilter($request->query('min_rating'));
        $priceFilter = $this->resolvePriceFilter($request->query('price'));
        $availableFilter = $this->resolveAvailableFilter($request->query('available'));
        $categoryFilter = is_string($categoryFilter) ? $categoryFilter : null;
        $subcategoryFilter = is_string($subcategoryFilter) ? $subcategoryFilter : null;

        return [
            'experts' => $searchFilter !== null
                ? $this->resolveExpertsBySearch(
                    searchFilter: $searchFilter,
                    categoryFilter: $categoryFilter,
                    subcategoryFilter: $subcategoryFilter,
                    skillsFilter: $skillsFilter,
                    sortFilter: $sortFilter,
                    minRatingFilter: $minRatingFilter,
                    priceFilter: $priceFilter,
                    availableFilter: $availableFilter,
                )
                : $this->resolveExpertsByCategory(
                    categories: $categories,
                    categoryFilter: $categoryFilter,
                    subcategoryFilter: $subcategoryFilter,
                    skillsFilter: $skillsFilter,
                    sortFilter: $sortFilter,
                    minRatingFilter: $minRatingFilter,
                    priceFilter: $priceFilter,
                    availableFilter: $availableFilter,
                ),
            'categoriesData' => $this->resolveCategoriesData($categories),
            'filters' => [
                'category' => $categoryFilter,
                'subcategory' => $subcategoryFilter,
                'skills' => $skillsFilter,
                'sort' => $sortFilter,
                'search' => $searchFilter,
                'min_rating' => $minRatingFilter,
                'price' => $priceFilter,
                'available' => $availableFilter,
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

    /**
     * @param  EloquentCollection<int, Category>  $categories
     * @param  array<int, string>  $skillsFilter
     * @return Collection<int, array<string, mixed>>
     */
    private function resolveExpertsByCategory(
        EloquentCollection $categories,
        ?string $categoryFilter,
        ?string $subcategoryFilter,
        array $skillsFilter,
        string $sortFilter,
        ?float $minRatingFilter,
        ?string $priceFilter,
        ?string $availableFilter,
    ): Collection {
        return $categories
            ->map(function (Category $category) use ($categoryFilter, $subcategoryFilter, $skillsFilter, $sortFilter, $minRatingFilter, $priceFilter, $availableFilter): ?array {
                if ($categoryFilter !== null && $categoryFilter !== 'all' && $category->slug !== $categoryFilter) {
                    return null;
                }

                $experts = $category->subCategories
                    ->flatMap(function ($subCategory) use ($subcategoryFilter, $skillsFilter): Collection {
                        if ($subcategoryFilter !== null && $subCategory->slug !== $subcategoryFilter) {
                            return collect();
                        }

                        return $subCategory->skills->flatMap(function ($skill) use ($skillsFilter): Collection {
                            if ($skillsFilter !== [] && ! in_array($skill->slug, $skillsFilter, true)) {
                                return collect();
                            }

                            return $skill->experts;
                        });
                    })
                    ->unique('id')
                    ->values();

                $experts = $this->filterExperts($experts, $minRatingFilter, $priceFilter, $availableFilter);
                $experts = $this->sortExperts($experts, $sortFilter);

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
            ->values();
    }

    /**
     * @param  array<int, string>  $skillsFilter
     * @return Collection<int, array<string, mixed>>
     */
    private function resolveExpertsBySearch(
        string $searchFilter,
        ?string $categoryFilter,
        ?string $subcategoryFilter,
        array $skillsFilter,
        string $sortFilter,
        ?float $minRatingFilter,
        ?string $priceFilter,
        ?string $availableFilter,
    ): Collection {
        if (Config::get('scout.driver') !== 'meilisearch') {
            throw new RuntimeException('Expert search requires SCOUT_DRIVER=meilisearch.');
        }

        $builder = Expert::search($searchFilter)
            ->where('status', ExpertStatus::Approved->value);

        if ($categoryFilter !== null && $categoryFilter !== 'all') {
            $builder->where('category_slugs', $categoryFilter);
        }

        if ($subcategoryFilter !== null) {
            $builder->where('subcategory_slugs', $subcategoryFilter);
        }

        if ($skillsFilter !== []) {
            $builder->whereIn('skill_slugs', $skillsFilter);
        }

        $this->applySearchFilters($builder, $minRatingFilter, $priceFilter);
        $this->applySearchSort($builder, $sortFilter);

        $experts = $builder
            ->take(100)
            ->get()
            ->load([
                'user:id,name,avatar',
                'skills.subCategory',
                'availabilities',
                'consultationPackages' => fn ($packageQuery) => $packageQuery
                    ->active()
                    ->ordered(),
            ]);

        $experts = $this->filterExperts($experts, $minRatingFilter, $priceFilter, $availableFilter);

        if ($experts->isEmpty()) {
            return collect();
        }

        return collect([
            [
                'category' => 'Search Results',
                'categorySlug' => 'search-results',
                'experts' => ExpertCardResource::collection($experts)->resolve(),
            ],
        ]);
    }

    private function applySearchFilters(ScoutBuilder $builder, ?float $minRatingFilter, ?string $priceFilter): void
    {
        if ($minRatingFilter !== null) {
            $builder->where('rating', '>=', $minRatingFilter);
        }

        $priceBounds = $this->priceBounds($priceFilter);

        if ($priceBounds === null) {
            return;
        }

        $builder->where('has_active_package', true);

        if ($priceBounds['min'] !== null) {
            $builder->where('min_price', '>=', $priceBounds['min']);
        }

        if ($priceBounds['max'] !== null) {
            $builder->where('min_price', '<=', $priceBounds['max']);
        }
    }

    private function applySearchSort(ScoutBuilder $builder, string $sortFilter): void
    {
        match ($sortFilter) {
            'price_high_low' => $builder->orderBy('price_sort_desc', 'desc'),
            'price_low_high' => $builder->orderBy('price_sort_asc', 'asc'),
            'highest_ratings' => $builder->orderBy('rating', 'desc'),
            'most_reviewed' => $builder->orderBy('total_reviews', 'desc'),
            default => null,
        };
    }

    /**
     * @param  Collection<int, Expert>  $experts
     * @return Collection<int, Expert>
     */
    private function sortExperts(Collection $experts, string $sortFilter): Collection
    {
        return match ($sortFilter) {
            'price_high_low' => $experts
                ->sortByDesc(fn (Expert $expert): float => (float) ($expert->consultationPackages->min('price') ?? 0))
                ->values(),

            'price_low_high' => $experts
                ->sortBy(fn (Expert $expert): float => (float) ($expert->consultationPackages->min('price') ?? PHP_FLOAT_MAX))
                ->values(),

            'highest_ratings' => $experts
                ->sortByDesc(fn (Expert $expert): float => (float) ($expert->rating ?? 0))
                ->values(),

            'most_reviewed' => $experts
                ->sortByDesc(fn (Expert $expert): int => (int) ($expert->total_reviews ?? 0))
                ->values(),

            default => $experts->values(),
        };
    }

    /**
     * @param  Collection<int, Expert>  $experts
     * @return Collection<int, Expert>
     */
    private function filterExperts(
        Collection $experts,
        ?float $minRatingFilter,
        ?string $priceFilter,
        ?string $availableFilter,
    ): Collection {
        $priceBounds = $this->priceBounds($priceFilter);

        return $experts
            ->filter(function (Expert $expert) use ($minRatingFilter, $priceBounds, $availableFilter): bool {
                if ($minRatingFilter !== null && (float) ($expert->rating ?? 0) < $minRatingFilter) {
                    return false;
                }

                if ($priceBounds !== null) {
                    $startingPrice = $this->startingPrice($expert);

                    if ($startingPrice === null) {
                        return false;
                    }

                    if ($priceBounds['min'] !== null && $startingPrice < $priceBounds['min']) {
                        return false;
                    }

                    if ($priceBounds['max'] !== null && $startingPrice > $priceBounds['max']) {
                        return false;
                    }
                }

                if ($availableFilter !== null && $availableFilter !== '' && ! $this->hasAvailableSlotForFilter($expert, $availableFilter)) {
                    return false;
                }

                return true;
            })
            ->values();
    }

    /**
     * @return array{min: float|null, max: float|null}|null
     */
    private function priceBounds(?string $priceFilter): ?array
    {
        return match ($priceFilter) {
            'under_500k' => ['min' => null, 'max' => 500000.0],
            '500k_1m' => ['min' => 500000.0, 'max' => 1000000.0],
            'over_1m' => ['min' => 1000000.0, 'max' => null],
            default => null,
        };
    }

    private function startingPrice(Expert $expert): ?float
    {
        $price = $expert->consultationPackages
            ->filter(fn ($package): bool => (bool) $package->is_active)
            ->min('price');

        return $price !== null ? (float) $price : null;
    }

    private function hasAvailableSlotForFilter(Expert $expert, string $availableFilter): bool
    {
        if ($expert->availability_status !== AvailabilityStatus::Available) {
            return false;
        }

        $timezone = config('app.timezone', 'Asia/Jakarta');

        if ($availableFilter === 'today') {
            return $this->hasAvailableSlotOnDate($expert, Carbon::today($timezone));
        }

        if (str_contains($availableFilter, ',')) {
            [$startStr, $endStr] = explode(',', $availableFilter, 2);
            try {
                $startDate = Carbon::parse($startStr, $timezone)->startOfDay();
                $endDate = Carbon::parse($endStr, $timezone)->startOfDay();

                $current = $startDate->copy();
                while ($current->lte($endDate)) {
                    if ($this->hasAvailableSlotOnDate($expert, $current)) {
                        return true;
                    }
                    $current->addDay();
                }

                return false;
            } catch (\Throwable) {
                return true;
            }
        }

        try {
            $targetDate = Carbon::parse($availableFilter, $timezone)->startOfDay();

            return $this->hasAvailableSlotOnDate($expert, $targetDate);
        } catch (\Throwable) {
            return true;
        }
    }

    private function hasAvailableSlotOnDate(Expert $expert, Carbon $targetDate): bool
    {
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($timezone);

        if ($targetDate->lt($now->copy()->startOfDay())) {
            return false;
        }

        $expert->loadMissing('consultationPackages');
        $minPackageDuration = $expert->consultationPackages
            ->where('is_active', true)
            ->min('duration_minutes');
        $durationMinutes = (int) ($minPackageDuration ?? 60);

        $expert->loadMissing('availabilities');

        $availabilities = $expert->availabilities
            ->where('is_available', true)
            ->where('day_of_week', $targetDate->dayOfWeek);

        if ($availabilities->isEmpty()) {
            return false;
        }

        $bookings = Appointment::query()
            ->where('expert_id', $expert->id)
            ->whereDate('appointment_date', $targetDate->toDateString())
            ->whereIn('status', [
                AppointmentStatus::PendingPayment,
                AppointmentStatus::PendingExpert,
                AppointmentStatus::Confirmed,
                AppointmentStatus::InProgress,
            ])
            ->get(['appointment_date', 'start_time', 'end_time']);

        foreach ($availabilities as $availability) {
            $availableStart = Carbon::createFromFormat(
                'Y-m-d H:i',
                $targetDate->toDateString().' '.Carbon::parse($availability->start_time)->format('H:i'),
                $timezone,
            );
            $availableEnd = Carbon::createFromFormat(
                'Y-m-d H:i',
                $targetDate->toDateString().' '.Carbon::parse($availability->end_time)->format('H:i'),
                $timezone,
            );

            $slotStart = $availableStart->copy();

            while ($slotStart->copy()->addMinutes($durationMinutes)->lte($availableEnd)) {
                $slotEnd = $slotStart->copy()->addMinutes($durationMinutes);

                if ($slotStart->lessThanOrEqualTo($now)) {
                    $slotStart->addMinutes($durationMinutes);

                    continue;
                }

                $slotStartLabel = $slotStart->format('H:i');
                $slotEndLabel = $slotEnd->format('H:i');
                $hasConflict = $bookings->contains(function (Appointment $booking) use ($slotStartLabel, $slotEndLabel): bool {
                    $bookingStart = Carbon::parse($booking->start_time)->format('H:i');
                    $bookingEnd = Carbon::parse($booking->end_time)->format('H:i');

                    return $slotStartLabel < $bookingEnd && $slotEndLabel > $bookingStart;
                });

                if (! $hasConflict) {
                    return true;
                }

                $slotStart->addMinutes($durationMinutes);
            }
        }

        return false;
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
