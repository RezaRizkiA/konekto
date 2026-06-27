<?php

declare(strict_types=1);

namespace App\Http\Controllers\OperationsAdmin;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class AppointmentController extends Controller
{
    /**
     * Display a listing of appointments for operations admin.
     */
    public function index(): Response
    {
        return Inertia::render('OperationsAdmin/Appointments/Index');
    }
}
