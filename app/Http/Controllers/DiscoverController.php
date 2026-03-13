<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Expert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class DiscoverController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = Auth::user();

        // =====================================================================
        // STEP 1: Get All Active Categories
        // =====================================================================
        $categories = Category::active()
            ->ordered()
            ->get();

        // =====================================================================
        // STEP 2: Transform Categories dengan Experts
        // =====================================================================
        $expertsByCategory = $categories->map(function ($category) {

            // ✅ Query experts through: category → subcategory → skill → expert
            $experts = Expert::whereHas('skills', function ($query) use ($category) {
                $query->whereHas('subCategory', function ($q) use ($category) {
                    $q->where('category_id', $category->id);
                });
            })
                ->where('status', 'approved')  // ✅ Only approved experts
                ->with('user:id,name,avatar')  // ✅ Eager load user data
                ->limit(4)  // ✅ Preview only
                ->get();


            // ✅ Skip category jika tidak ada expert approved
            if ($experts->isEmpty()) {
                Log::warning('No experts for category:', ['name' => $category->name]);
                return null;
            }

            // ✅ Format data untuk frontend
            return [
                'category' => $category->name,
                'experts' => $experts->map(fn($expert) => [
                    'id' => $expert->id,
                    'name' => $expert->user?->name ?? 'Unknown',
                    'title' => $expert->current_position ?? 'Expert',
                    'price' => 'Rp ' . number_format($expert->session_price ?? 0, 0, ',', '.'),
                    'rating' => $expert->rating_avg ?? 0,
                    'image' => $expert->user?->avatar ?? null,
                    'isTopRated' => $expert->is_top_rated ?? false,
                ]),
            ];
        })
            ->filter()  // ✅ Remove null categories (no experts)
            ->values(); // ✅ Reset array keys

        // =====================================================================
        // STEP 3: Return to Frontend
        // =====================================================================
        return Inertia::render('Dashboard/Home', [
            'auth' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar' => $user->avatar,
                ],
            ],
            'experts' => $expertsByCategory,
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
    public function show(string $id)
    {
        //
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
