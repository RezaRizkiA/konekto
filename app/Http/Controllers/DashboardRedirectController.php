<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Dashboard\ResolveDashboardRouteAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class DashboardRedirectController extends Controller
{
    public function __invoke(
        Request $request,
        ResolveDashboardRouteAction $resolveDashboardRoute,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user !== null, 401);

        return redirect()->route($resolveDashboardRoute->handle($user));
    }
}
