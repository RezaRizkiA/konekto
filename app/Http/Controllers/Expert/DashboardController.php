<?php

declare(strict_types=1);

namespace App\Http\Controllers\Expert;

use App\Actions\Experts\GetExpertDashboardDataAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    public function index(
        Request $request,
        GetExpertDashboardDataAction $dashboardData,
    ): Response {
        return Inertia::render(
            'Experts/Dashboard',
            $dashboardData->handle($request->user()),
        );
    }
}
