<?php

declare(strict_types=1);

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use App\Models\ConsultationPackage;
use App\Models\PackageClickLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class CheckoutRedirectController extends Controller
{
    public function redirect(Request $request, ConsultationPackage $package): RedirectResponse
    {
        PackageClickLog::query()->create([
            'consultation_package_id' => $package->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $expert = $package->expert;
        if ($expert === null || $expert->user === null) {
            abort(404, 'Expert tidak ditemukan.');
        }

        // Alihkan ke profil expert dengan pre-select package via query parameter
        return redirect()->away(
            route('experts.show', ['expert' => $expert->slug]) . '?package=' . $package->id
        );
    }
}
