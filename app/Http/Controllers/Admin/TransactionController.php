<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\GetAdminManagementDataAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class TransactionController extends Controller
{
    public function index(Request $request, GetAdminManagementDataAction $action): Response
    {
        return Inertia::render('Admin/Transactions/Index', $action->transactions($request->only('search', 'status', 'from', 'to')));
    }
}
