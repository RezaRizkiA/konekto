<?php

declare(strict_types=1);

namespace App\Http\Controllers\Expert;

use App\Actions\Experts\GetCatalogCategoriesAction;
use App\Actions\Experts\GetExpertShowDataAction;
use App\Actions\Experts\GetFilteredExpertsAction;
use App\Actions\Experts\GetPopularSearchesAction;
use App\Actions\Experts\ResolveExpertIndexFiltersAction;
use App\Http\Controllers\Controller;
use App\Models\Expert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

final class ExpertController extends Controller
{
    public function __construct(
        private readonly GetCatalogCategoriesAction $getCatalogCategories,
        private readonly ResolveExpertIndexFiltersAction $resolveFilters,
        private readonly GetFilteredExpertsAction $getFilteredExperts,
        private readonly GetPopularSearchesAction $getPopularSearches,
        private readonly GetExpertShowDataAction $getShowData,
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, ?string $category = null, ?string $subcategory = null): Response
    {
        $catalog = $this->getCatalogCategories->handle();
        $filters = $this->resolveFilters->handle($request, $category, $subcategory);

        return Inertia::render('Experts/Index', [
            'experts' => $this->getFilteredExperts->handle($catalog['categories'], $filters),
            'categoriesData' => $catalog['categoriesData'],
            'filters' => $filters,
            'popularSearches' => $this->getPopularSearches->handle($catalog['categories']),
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(Expert $expert): Response
    {
        $data = $this->getShowData->handle($expert);

        return Inertia::render('Experts/Show', [
            'expert' => $data['expert'],
            'packages' => $data['packages'],
            'available_slots' => $data['available_slots'],
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
        ]);
    }
}
