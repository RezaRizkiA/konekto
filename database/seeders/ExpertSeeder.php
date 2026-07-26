<?php

namespace Database\Seeders;

use App\Models\Expert;
use Database\Seeders\Services\ExpertSeederService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ExpertSeeder extends Seeder
{
    protected ExpertSeederService $service;

    public function __construct()
    {
        $this->service = new ExpertSeederService();
    }

    public function run(): void
    {
        $command = $this->command;
        $command?->warn('This will delete all existing experts and recreate them with avatars.');

        DB::transaction(function () use ($command) {
            $this->service->cleanExistingExperts();
            $this->service->ensureExpertRole();

            $validCategories = $this->service->getValidCategories();

            if ($validCategories->isEmpty()) {
                $command?->warn('Need at least 1 category with skills. Please run CategorySeeder first.');
                return;
            }

            $avatarImages = $this->service->getAvatarImages();
            $expertCount = count($avatarImages);

            $command?->info("Found {$expertCount} avatar images.");

            Expert::withoutSyncingToSearch(function () use (
                $validCategories,
                $avatarImages,
                $expertCount,
                $command
            ) {
                $command?->info("Creating {$expertCount} experts (matching avatar count).");

                foreach ($avatarImages as $expertIndex => $imageData) {
                    $expert = $this->service->createExpertWithUser($imageData, $expertIndex);

                    if ($expert->user) {
                        $expert->user->assignRole('expert');
                    }

                    $pickedSubcategories = $this->service->attachRandomSkills($expert, $validCategories);

                    $this->service->updateExpertProfile($expert, $pickedSubcategories);

                    $this->service->createConsultationPackages($expert, $pickedSubcategories, $expertIndex);
                }

                $command?->info("Successfully seeded {$expertCount} experts with avatars, skills, and packages!");
            });
        });
    }
}
