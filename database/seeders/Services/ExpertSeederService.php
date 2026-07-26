<?php

namespace Database\Seeders\Services;

use App\Models\Category;
use App\Models\ConsultationPackage;
use App\Models\Expert;
use App\Models\User;
use Database\Seeders\DataProviders\ExpertData;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

class ExpertSeederService
{
    public function cleanExistingExperts(): void
    {
        $existingUserIds = Expert::pluck('user_id')->filter()->toArray();
        Expert::query()->delete();

        if (! empty($existingUserIds)) {
            User::whereIn('id', $existingUserIds)->delete();
        }
    }

    public function ensureExpertRole(): void
    {
        Role::firstOrCreate(['name' => 'expert', 'guard_name' => 'web']);
    }

    public function getValidCategories(): Collection
    {
        $categories = Category::with('subCategories.skills')->get();

        return $categories->filter(function ($cat) {
            return $cat->subCategories->contains(fn ($sub) => $sub->skills->isNotEmpty());
        });
    }

    public function getAvatarImages(): array
    {
        // Secara eksplisit menggunakan s3 untuk verifikasi bucket saat seeding
        $peopleImages = array_map(function ($path) {
            return [
                'path' => $path,
                'name' => $this->extractNameFromFilename(basename($path)),
                'type' => 'people',
            ];
        }, Storage::disk('s3')->files('images/people'));

        $staffImages = array_map(function ($path) {
            return [
                'path' => $path,
                'name' => null,
                'type' => 'staff',
            ];
        }, Storage::disk('s3')->files('images/staff'));

        $allImages = array_merge($peopleImages, $staffImages);
        shuffle($allImages);

        return $allImages;
    }

    protected function extractNameFromFilename(string $filename): string
    {
        $nameWithoutExtension = pathinfo($filename, PATHINFO_FILENAME);

        $parts = explode('-', $nameWithoutExtension);

        $formattedParts = array_map(function ($part) {
            return ucfirst(strtolower($part));
        }, $parts);

        return implode(' ', $formattedParts);
    }

    public function createExpertWithUser(array $imageData, int $index): Expert
    {
        $userName = $imageData['name'] ?? fake()->name();

        $user = User::factory()->onboardingCompleted()->create([
            'name' => $userName,
            'avatar' => $imageData['path'],
        ]);

        $expert = Expert::factory()->approved()->make([
            'user_id' => $user->id,
        ]);
        $expert->save();

        return $expert;
    }

    public function attachRandomSkills(Expert $expert, Collection $validCategories): Collection
    {
        $pickedCategory = $validCategories->random();

        $allSubcategories = $pickedCategory->subCategories
            ->filter(fn ($sub) => $sub->skills->isNotEmpty())
            ->shuffle();

        $subcategoryCount = min(5, $allSubcategories->count());
        $pickedSubcategories = $allSubcategories->take($subcategoryCount);

        $skillIds = collect();
        foreach ($pickedSubcategories as $sub) {
            $skillIds->push($sub->skills->random()->id);
        }

        $remainingNeeded = 6 - $skillIds->count();
        if ($remainingNeeded > 0) {
            $allSkillPool = $pickedSubcategories
                ->flatMap(fn ($sub) => $sub->skills->pluck('id'))
                ->diff($skillIds)
                ->shuffle();

            $skillIds = $skillIds->merge($allSkillPool->take($remainingNeeded));
        }

        $expert->skills()->attach($skillIds->unique()->toArray());

        return $pickedSubcategories;
    }

    public function updateExpertProfile(Expert $expert, Collection $pickedSubcategories): void
    {
        $primaryDomainName = $pickedSubcategories->first()->name;

        $professionPool = ExpertData::getProfessionPool();
        $profession = $professionPool[$primaryDomainName] ?? "{$primaryDomainName} Specialist";

        $bioPool = ExpertData::getBioPool();
        $bioOptions = $bioPool[$primaryDomainName] ?? [ExpertData::getDefaultBioPool()];
        $bioParagraphs = $bioOptions[array_rand($bioOptions)];

        $languagePools = ExpertData::getLanguagePools();
        $certificationPools = ExpertData::getCertificationPools();

        $expert->update([
            'profession' => $profession,
            'bio' => is_array($bioParagraphs) ? implode("\n\n", $bioParagraphs) : $bioParagraphs,
            'rating' => 0,
            'total_reviews' => 0,
            'total_appointments' => 0,
            'languages' => $languagePools[array_rand($languagePools)],
            'certifications' => collect($certificationPools)
                ->random(rand(1, 4))
                ->values()
                ->toArray(),
        ]);
    }

    public function createConsultationPackages(
        Expert $expert,
        Collection $pickedSubcategories,
        int $expertIndex
    ): void {
        $packageTemplates = ExpertData::getPackageTemplates();
        $packagePriceOptions = ExpertData::getPackagePriceOptions();
        $preConsultationQuestionsPool = ExpertData::getPreConsultationQuestionsPool();

        foreach ($pickedSubcategories as $subIndex => $subCategory) {
            foreach ($packageTemplates as $template) {
                $priceOptions = $packagePriceOptions[$template['tier']];
                $questions = $preConsultationQuestionsPool[$template['tier']][0] ?? null;

                ConsultationPackage::create(array_merge($template, [
                    'expert_id' => $expert->id,
                    'subcategory_id' => $subCategory->id,
                    'price' => $priceOptions[($expertIndex + $subIndex) % count($priceOptions)],
                    'pre_consultation_questions' => $questions,
                ]));
            }
        }
    }
}
