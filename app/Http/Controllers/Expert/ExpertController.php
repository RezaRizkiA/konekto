<?php

declare(strict_types=1);

namespace App\Http\Controllers\Expert;

use App\Actions\Experts\GetExpertIndexDataAction;
use App\Actions\Experts\GetExpertShowDataAction;
use App\Http\Controllers\Controller;
use App\Models\Expert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

final class ExpertController extends Controller
{
    public function __construct(
        private readonly GetExpertIndexDataAction $getIndexData,
        private readonly GetExpertShowDataAction $getShowData,
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $data = $this->getIndexData->handle($request);

        return Inertia::render('Experts/Index', [
            'experts' => $data['experts'],
            'categoriesData' => $data['categoriesData'],
            'filters' => $data['filters'],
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
