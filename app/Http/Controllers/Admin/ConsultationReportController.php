<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\GetAdminManagementDataAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

final class ConsultationReportController extends Controller
{
    public function index(Request $request, GetAdminManagementDataAction $action): Response
    {
        return Inertia::render('Admin/Reports/Consultations/Index', $action->consultationReport($request->only('search', 'status', 'from', 'to')));
    }

    public function export(Request $request, GetAdminManagementDataAction $action): SymfonyResponse
    {
        $format = $request->input('format', 'csv');
        if ($format === 'pdf') {
            return $action->exportPdf($request->only('search', 'status', 'from', 'to'));
        }
        if ($format === 'xlsx') {
            return $action->exportXlsx($request->only('search', 'status', 'from', 'to'));
        }
        return $action->exportCsv($request->only('search', 'status', 'from', 'to'));
    }
}
