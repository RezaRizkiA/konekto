<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profile;

use App\Actions\Profile\UpdateExpertProfessionalInfoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdateExpertProfessionalProfileRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Redirect;

final class ExpertProfessionalProfileController extends Controller
{
    /**
     * Update expert professional profile details.
     */
    public function update(
        UpdateExpertProfessionalProfileRequest $request,
        UpdateExpertProfessionalInfoAction $action
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        $action->handle($user, $request->validated());

        return Redirect::back()->with('success', 'Profil profesional berhasil diperbarui.');
    }
}
