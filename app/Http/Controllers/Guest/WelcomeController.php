<?php

declare(strict_types=1);

namespace App\Http\Controllers\Guest;

use App\Actions\Guest\GetActiveCategoriesAction;
use App\Actions\Guest\GetFeaturedExpertsAction;
use App\Http\Controllers\Controller;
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
            'featuredExperts' => $this->getFeaturedExperts->handle(),
            'categories' => $this->getActiveCategories->handle(),
        ]);
    }
}