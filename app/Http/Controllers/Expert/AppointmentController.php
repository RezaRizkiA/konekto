<?php

declare(strict_types=1);

namespace App\Http\Controllers\Expert;

use App\Actions\Experts\GetExpertAppointmentIndexDataAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class AppointmentController extends Controller
{
    public function index(Request $request, GetExpertAppointmentIndexDataAction $action): Response
    {
        return Inertia::render('Experts/Appointments/Index', $action->handle(
            user: $request->user(),
            filters: [
                'status' => $request->query('status'),
                'search' => $request->query('search'),
                'sort' => $request->query('sort'),
                'date' => $request->query('date'),
                'view' => $request->query('view'),
                'calendar_view' => $request->query('calendar_view'),
                'anchor_date' => $request->query('anchor_date'),
                'page' => $request->query('page'),
            ],
        ));
    }
}
