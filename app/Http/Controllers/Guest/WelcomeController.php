<?php

declare(strict_types=1);

namespace App\Http\Controllers\Guest;

use App\Actions\Guest\GetActiveCategoriesAction;
use App\Actions\Guest\GetFeaturedExpertsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Guest\GetExpertsByCategoryRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

final class WelcomeController extends Controller
{
    public function __construct(
        private readonly GetFeaturedExpertsAction $getFeaturedExperts,
        private readonly GetActiveCategoriesAction $getActiveCategories,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Guest/Welcome', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'featuredExperts' => $this->getFeaturedExperts->execute(),
            'categories' => $this->getActiveCategories->execute(),
        ]);
    }

    public function expertsByCategory(GetExpertsByCategoryRequest $request): JsonResponse
    {
        $categorySlug = $request->validated('category');

        return response()->json(
            $this->getFeaturedExperts->execute(
                is_string($categorySlug) ? $categorySlug : null
            )
        );
    }
}