<?php

declare(strict_types=1);

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

final class LegalController extends Controller
{
    public function terms(): Response
    {
        return $this->render('Guest/Legal/Terms');
    }

    public function privacy(): Response
    {
        return $this->render('Guest/Legal/Privacy');
    }

    private function render(string $component): Response
    {
        return Inertia::render($component, [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'effectiveDate' => 'June 25, 2026',
        ]);
    }
}
