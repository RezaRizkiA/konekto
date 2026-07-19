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
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, GetExpertIndexDataAction $action): Response
    {
        return Inertia::render('Experts/Index', array_merge($action->handle($request), [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
        ]));
    }

    /**
     * Display the specified resource.
     */
    public function show(Expert $expert, GetExpertShowDataAction $action): Response
    {
        return Inertia::render('Experts/Show', array_merge($action->handle($expert), [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
        ]));
    }
}
