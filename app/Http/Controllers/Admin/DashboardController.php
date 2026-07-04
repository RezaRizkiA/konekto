<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\DashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display admin dashboard.
     */
    public function index(DashboardService $service, Request $request): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'stats' => $service->getStats($request->user()),
        ]);
    }
}
