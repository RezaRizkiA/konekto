<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\GetSupportQueueDataAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class SupportQueueController extends Controller
{
    public function index(Request $request, GetSupportQueueDataAction $action): Response
    {
        return Inertia::render('Admin/SupportQueue/Index', $action->handle($request));
    }
}
