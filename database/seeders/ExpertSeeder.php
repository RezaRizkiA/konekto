<?php

namespace Database\Seeders;

use App\Models\Expert;
use Database\Seeders\DataProviders\ExpertData;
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

            $consultantsData = ExpertData::getConsultantsData();
            $consultantCount = count($consultantsData);

            $command?->info("Found {$consultantCount} consultants to seed.");

            Expert::withoutSyncingToSearch(function () use (
                $consultantsData,
                $consultantCount,
                $command
            ) {
                $command?->info("Creating {$consultantCount} taxonomy consultants.");

                $usedAvatarPaths = [];
                $expertIndex = 0;

                foreach ($consultantsData as $consultantName => $consultantInfo) {
                    $expert = $this->service->createExpertForConsultant($consultantInfo, $usedAvatarPaths);

                    if ($expert->user) {
                        $expert->user->assignRole('expert');
                        $expert->user->update(['onboarding_completed' => true]);
                    }

                    $matchedSubcategories = $this->service->attachTaxonomySkills($expert, $consultantInfo);

                    $this->service->updateConsultantProfile($expert, $consultantInfo, $expertIndex);

                    $this->service->createDefaultAvailability($expert, $expertIndex);

                    $this->service->createConsultationPackages($expert, $matchedSubcategories, $expertIndex);

                    $expertIndex++;
                }

                $command?->info("Successfully seeded {$consultantCount} consultants with skills and packages!");
            });
        });
    }
}
