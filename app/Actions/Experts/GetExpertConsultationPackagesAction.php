<?php

declare(strict_types=1);

namespace App\Actions\Experts;

use App\Http\Resources\Expert\ConsultationPackageResource;
use App\Models\Expert;

final readonly class GetExpertConsultationPackagesAction
{
    /**
     * Get and format the expert's consultation packages list for management in dashboard.
     *
     * @return array<int, array<string, mixed>>
     */
    public function handle(Expert $expert): array
    {
        $packages = $expert->consultationPackages()
            ->with('subCategory')
            ->ordered()
            ->get();

        return ConsultationPackageResource::collection($packages)->resolve();
    }
}
