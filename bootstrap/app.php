<?php

use App\Http\Middleware\CheckRole;
use App\Http\Middleware\EnsureExpertIsApproved;
use App\Http\Middleware\EnsureExpertOnboardingCompleted;
use App\Http\Middleware\EnsureOnboardingCompleted;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetUserLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('web')
                ->group(base_path('routes/admin.php'));
        },
    )
    ->withBroadcasting(__DIR__.'/../routes/channels.php', [
        'middleware' => ['web', 'auth'],
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SetUserLocale::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'payments/midtrans/notification',
        ]);

        $middleware->alias([
            'role' => CheckRole::class,
            'permission' => PermissionMiddleware::class,
            'onboarding' => EnsureOnboardingCompleted::class,
            'expert.approved' => EnsureExpertIsApproved::class,
            'expert.onboarding' => EnsureExpertOnboardingCompleted::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (HttpException $exception, Request $request) {
            $isLogoutRequest = $request->routeIs('logout') || $request->is('logout');
            $isTokenMismatch = $exception->getStatusCode() === 419
                && $exception->getPrevious() instanceof TokenMismatchException;

            if ($isTokenMismatch && $request->isMethod('post') && $isLogoutRequest) {
                return redirect()
                    ->route('welcome')
                    ->with('warning', 'Sesi Anda sudah berakhir. Silakan login kembali jika ingin melanjutkan.');
            }

            return null;
        });
    })->create();
