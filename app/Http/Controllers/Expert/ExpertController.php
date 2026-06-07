<?php

declare(strict_types=1);

namespace App\Http\Controllers\Expert;

use App\Actions\Experts\GetExpertIndexDataAction;
use App\Actions\Experts\GetExpertShowDataAction;
use App\Http\Controllers\Controller;
use App\Models\Expert;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ExpertController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, GetExpertIndexDataAction $action): Response
    {
        return Inertia::render('Experts/Index', $action->handle($request));
    }

    /**
     * Display the specified resource.
     */
    public function show(Expert $expert, GetExpertShowDataAction $action): Response
    {
        return Inertia::render('Experts/Show', $action->handle($expert));
    }
}
