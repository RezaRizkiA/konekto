<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Expert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class DiscoverController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // =====================================================================
        // STEP 1: Get All Active Categories
        // =====================================================================
        $categories = Category::active()
            ->ordered()
            ->with(['subCategories.skills.experts' => function ($query) {
                $query->where('status', 'approved')
                    ->with(['user:id,name,avatar', 'skills.subCategory']);
            }])
            ->get();

        $categoryFilter = $request->query('category');
        $subcategoryFilter = $request->query('subcategory');
        $skillsFilter = $request->query('skills');
        if (is_string($skillsFilter)) {
            $skillsFilter = explode(',', $skillsFilter);
        }
        $sortFilter = $request->query('sort', 'recommended');

        // =====================================================================
        // STEP 2: Transform Categories dengan Experts
        // =====================================================================
        $expertsByCategory = $categories->map(function ($category) use ($categoryFilter, $subcategoryFilter, $skillsFilter, $sortFilter) {

            // Jika filter category aktif dan bukan category ini, skip.
            if ($categoryFilter && $categoryFilter !== 'All Expert' && $category->name !== $categoryFilter) {
                return null;
            }

            // Query experts through: category → subcategory → skill → expert
            $experts = $category->subCategories
                ->flatMap(function ($sub) use ($subcategoryFilter, $skillsFilter) {
                    if ($subcategoryFilter && $sub->name !== $subcategoryFilter) {
                        return collect();
                    }

                    return $sub->skills->flatMap(function ($skill) use ($skillsFilter) {
                        if (! empty($skillsFilter) && ! in_array($skill->name, $skillsFilter)) {
                            return collect();
                        }

                        return $skill->experts;
                    });
                })
                ->unique('id');

            // Apply Sort
            if ($sortFilter === 'price_high_low') {
                $experts = $experts->sortByDesc('hourly_rate');
            } elseif ($sortFilter === 'price_low_high') {
                $experts = $experts->sortBy('hourly_rate');
            } elseif ($sortFilter === 'highest_ratings') {
                $experts = $experts->sortByDesc('rating');
            } elseif ($sortFilter === 'most_reviewed') {
                $experts = $experts->sortByDesc('total_reviews');
            }

            if ($experts->isEmpty()) {
                return null;
            }

            return [
                'category' => $category->name,
                'experts' => $experts->map(fn ($expert) => [
                    'id' => $expert->id,
                    'slug' => $expert->slug,
                    'name' => $expert->user?->name ?? 'Unknown',
                    'title' => $expert->current_position ?? 'Expert',
                    'price' => 'Rp '.number_format($expert->hourly_rate ?? 0, 0, ',', '.'),
                    'rating' => (float) ($expert->rating ?? 0),
                    'image' => $expert->user?->avatar ?? null,
                    'isTopRated' => (float) ($expert->rating ?? 0) >= 4.5,
                    'subcategories' => $expert->skills->map(fn ($s) => $s->subCategory->name)->unique()->values()->toArray(),
                    'skills' => $expert->skills->pluck('name')->toArray(),
                ])->values()->toArray(),
            ];
        })
            ->filter()
            ->values();

        // Format categories data for AppHero component
        $categoriesData = ['All Expert' => null];
        foreach ($categories as $category) {
            $subCats = [];
            foreach ($category->subCategories as $subCategory) {
                $skills = $subCategory->skills->pluck('name')->toArray();
                if (! empty($skills)) {
                    $subCats[$subCategory->name] = $skills;
                }
            }
            $categoriesData[$category->name] = empty($subCats) ? null : $subCats;
        }

        // =====================================================================
        // STEP 3: Return to Frontend
        // =====================================================================
        return Inertia::render('Experts/Index', [
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar' => $user->avatar,
                ] : null,
            ],
            'experts' => $expertsByCategory,
            'categoriesData' => $categoriesData,
            'filters' => [
                'category' => $categoryFilter,
                'subcategory' => $subcategoryFilter,
                'skills' => $skillsFilter,
                'sort' => $sortFilter,
            ],
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $slug)
    {
        $expert = Expert::where('slug', $slug)
            ->where('status', 'approved')
            ->with([
                'user:id,name,avatar,email',
                'skills.subCategory.category',
                'reviews.user:id,name,avatar',
            ])
            ->firstOrFail();

        $user = Auth::user();

        return Inertia::render('Experts/Show', [
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar' => $user->avatar,
                ] : null,
            ],
            'expert' => [
                'id' => $expert->id,
                'slug' => $expert->slug,
                'name' => $expert->user?->name ?? 'Unknown',
                'avatar' => $expert->user?->avatar ?? null,
                'title' => $expert->current_position ?? 'Expert',
                'bio' => $expert->bio ?? '',
                'detailed_experience' => $expert->detailed_experience ?? '',
                'hourly_rate' => (float) ($expert->hourly_rate ?? 0),
                'rating' => (float) ($expert->rating ?? 0),
                'total_reviews' => (int) ($expert->total_reviews ?? 0),
                'total_appointments' => (int) ($expert->total_appointments ?? 0),
                'years_of_experience' => (int) ($expert->years_of_experience ?? 0),
                'linkedin_url' => $expert->linkedin_url,
                'portfolio_url' => $expert->portfolio_url,
                'is_verified' => $expert->is_verified,
                'availability_status' => $expert->availability_status,
                'languages' => $expert->languages ?? [],
                'certifications' => $expert->certifications ?? [],
                'education' => $expert->education,
                'skills' => $expert->skills->pluck('name')->toArray(),
                'categories' => $expert->skills
                    ->map(fn ($s) => $s->subCategory?->category?->name)
                    ->filter()
                    ->unique()
                    ->values()
                    ->toArray(),
                'reviews' => $expert->reviews->map(fn ($review) => [
                    'id' => $review->id,
                    'user' => $review->user?->name ?? 'Anonymous',
                    'avatar' => $review->user?->avatar ?? null,
                    'rating' => (float) $review->rating,
                    'comment' => $review->comment ?? '',
                    'date' => $review->created_at->diffForHumans(),
                ])->toArray(),
            ],
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
