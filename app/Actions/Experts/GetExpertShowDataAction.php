<?php

declare(strict_types=1);

namespace App\Actions\Experts;

use App\Enums\ExpertStatus;
use App\Http\Resources\Expert\ConsultationPackageResource;
use App\Http\Resources\Expert\ExpertShowResource;
use App\Models\Expert;

final readonly class GetExpertShowDataAction
{
    public function __construct(
        private GenerateExpertAvailableSlotsAction $generateExpertAvailableSlots,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(Expert $expert): array
    {
        abort_unless($expert->status === ExpertStatus::Approved, 404);

        $expert->load([
            'user:id,name,avatar,email',
            'skills.subCategory.category',
            'reviews.user:id,name,avatar',
            'consultationPackages' => fn ($query) => $query->active()->ordered(),
            'availabilities' => fn ($query) => $query->where('is_available', true),
        ]);

        return [
            'expert' => ExpertShowResource::make($expert)->resolve(),
            'packages' => ConsultationPackageResource::collection($expert->consultationPackages)->resolve(),
            'available_slots' => $this->generateExpertAvailableSlots->handle($expert),
        ];
    }
}
