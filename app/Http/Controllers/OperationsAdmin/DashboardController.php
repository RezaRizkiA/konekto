<?php

declare(strict_types=1);

namespace App\Http\Controllers\OperationsAdmin;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    /**
     * Display the operations admin dashboard.
     */
    public function index(): Response
    {
        return Inertia::render('OperationsAdmin/Dashboard');
    }
}
