<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Expert;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the user discovery dashboard.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $search = $request->input('search');

        // Get user's interests for personalized recommendations
        $interests = $user->interests ?? [];

        // Popular categories
        $categories = Category::select('id', 'name', 'icon')
            ->active()
            ->ordered()
            ->get();

        // Build experts query
        $expertsQuery = Expert::with(['user:id,name,avatar', 'skills:id,name'])
            ->active()
            ->verified()
            ->select([
                'id',
                'user_id',
                'slug',
                'bio',
                'hourly_rate',
                'rating',
                'total_reviews',
                'years_of_experience',
                'availability_status',
                'is_verified',
            ]);

        // Search filter
        if ($search) {
            $expertsQuery->where(function ($query) use ($search) {
                $query->whereHas('user', function ($q) use ($search) {
                    $q->where('name', 'ilike', "%{$search}%");
                })
                ->orWhereHas('skills', function ($q) use ($search) {
                    $q->where('name', 'ilike', "%{$search}%");
                })
                ->orWhere('bio', 'ilike', "%{$search}%");
            });
        }

        // Prioritize by interests if user has them
        if (!empty($interests) && !$search) {
            $expertsQuery->whereHas('skills.subCategory.category', function ($query) use ($interests) {
                $query->whereIn('id', $interests);
            });
        }

        // Order by rating and reviews
        $experts = $expertsQuery
            ->orderByDesc('rating')
            ->orderByDesc('total_reviews')
            ->limit(12)
            ->get()
            ->map(function ($expert) {
                return [
                    'id' => $expert->id,
                    'slug' => $expert->slug,
                    'name' => $expert->user->name,
                    'avatar' => $expert->user->avatar 
                        ? "/storage/{$expert->user->avatar}" 
                        : null,
                    'bio' => \Str::limit($expert->bio, 100),
                    'hourly_rate' => $expert->hourly_rate,
                    'rating' => round((float) ($expert->rating ?? 0), 1),
                    'total_reviews' => $expert->total_reviews,
                    'years_of_experience' => $expert->years_of_experience,
                    'is_available' => $expert->availability_status === 'available',
                    'is_verified' => $expert->is_verified,
                    'skills' => $expert->skills->take(3)->pluck('name'),
                ];
            });

        // Featured experts (top rated)
        $featuredExperts = Expert::with(['user:id,name,avatar'])
            ->active()
            ->verified()
            ->whereNotNull('rating')
            ->where('rating', '>=', 4)
            ->orderByDesc('rating')
            ->limit(5)
            ->get()
            ->map(function ($expert) {
                return [
                    'id' => $expert->id,
                    'slug' => $expert->slug,
                    'name' => $expert->user->name,
                    'avatar' => $expert->user->avatar 
                        ? "/storage/{$expert->user->avatar}" 
                        : null,
                    'rating' => round((float) ($expert->rating ?? 0), 1),
                    'hourly_rate' => $expert->hourly_rate,
                ];
            });

        return Inertia::render('User/Dashboard', [
            'categories' => $categories,
            'experts' => $experts,
            'featuredExperts' => $featuredExperts,
            'search' => $search,
            'hasInterests' => !empty($interests),
        ]);
    }
}
