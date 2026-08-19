<?php

namespace Database\Seeders\Services;

use App\Models\Category;
use App\Models\ConsultationPackage;
use App\Models\Expert;
use App\Models\ExpertAvailability;
use App\Models\Skill;
use App\Models\SubCategory;
use App\Models\User;
use Database\Seeders\DataProviders\ExpertData;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class ExpertSeederService
{
    public function cleanExistingExperts(): void
    {
        $existingUserIds = Expert::withTrashed()->pluck('user_id')->filter()->toArray();
        Expert::withTrashed()->forceDelete();

        if (! empty($existingUserIds)) {
            User::withTrashed()->whereIn('id', $existingUserIds)->forceDelete();
        }

        User::withTrashed()->where('email', 'like', '%@narapatih.id')
            ->whereNotIn('email', ['superadmin@narapatih.id', 'support@narapatih.id'])
            ->forceDelete();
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

    public function getAvatarImages(?string $gender = null): array
    {
        $staffImages = [];

        try {
            $staffFiles = Storage::disk('s3')->files('images/staff');
            foreach ($staffFiles as $path) {
                $filename = basename($path);
                $imgGender = (stripos($filename, 'female') !== false) ? 'female' : 'male';

                if ($gender === null || $gender === $imgGender) {
                    $staffImages[] = [
                        'path' => $path,
                        'name' => null,
                        'type' => 'staff',
                        'gender' => $imgGender,
                    ];
                }
            }
        } catch (\Exception $e) {
            $staffImages = [];
        }

        return $staffImages;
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

    public function createExpertForConsultant(array $consultantData, array &$usedAvatarPaths): Expert
    {
        $userName = $consultantData['name'];
        $slugName = Str::slug($userName, '_');
        $cleanEmailName = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $userName));
        $email = $cleanEmailName.'@narapatih.id';
        $gender = $consultantData['gender'] ?? 'male';

        $avatarPath = $consultantData['avatar_file'] ?? null;

        if (! $avatarPath) {
            $avatarPool = $this->getAvatarImages($gender);
            foreach ($avatarPool as $img) {
                if (! in_array($img['path'], $usedAvatarPaths)) {
                    $avatarPath = $img['path'];
                    $usedAvatarPaths[] = $avatarPath;
                    break;
                }
            }

            if (! $avatarPath && ! empty($avatarPool)) {
                $avatarPath = $avatarPool[array_rand($avatarPool)]['path'];
            }
        } else {
            $usedAvatarPaths[] = $avatarPath;
        }

        $user = User::factory()->onboardingCompleted()->create([
            'name' => $userName,
            'username' => $slugName,
            'email' => $email,
            'avatar' => $avatarPath,
            'gender' => $gender,
        ]);

        $expert = Expert::factory()->approved()->make([
            'user_id' => $user->id,
        ]);
        $expert->save();

        return $expert;
    }

    public function attachTaxonomySkills(Expert $expert, array $consultantData): Collection
    {
        if (! empty($consultantData['skills'])) {
            $skills = Skill::whereIn('name', $consultantData['skills'])->get();
            $expert->skills()->sync($skills->pluck('id'));

            return SubCategory::whereIn('id', $skills->pluck('sub_category_id')->unique())->get();
        }

        $subCatNames = $consultantData['subcategories'];
        $subCategories = SubCategory::with('skills')
            ->whereIn('name', $subCatNames)
            ->get();

        $skillIds = Skill::whereIn('sub_category_id', $subCategories->pluck('id'))
            ->pluck('id')
            ->toArray();

        $expert->skills()->sync($skillIds);

        return $subCategories;
    }

    public function updateConsultantProfile(Expert $expert, array $consultantData, int $expertIndex = 0): void
    {
        $profession = $consultantData['profession'] ?? 'Senior Consultant';
        $bioHtml = $this->buildBioHtml($consultantData);
        $languages = $consultantData['languages'] ?? ['Indonesia', 'English'];
        $certifications = $consultantData['certifications'] ?? [];

        $primarySub = $consultantData['subcategories'][0] ?? 'Consulting';

        $education = $consultantData['education'] ?? $this->generateEducation($primarySub, $expertIndex);
        $workExperiences = $consultantData['work_experiences'] ?? $this->generateWorkExperiences($primarySub, $expertIndex);

        $verificationDoc = $this->resolveVerificationDoc($expertIndex);

        $expert->update([
            'profession' => $profession,
            'bio' => $bioHtml,
            'rating' => 0,
            'total_reviews' => 0,
            'total_appointments' => 0,
            'languages' => $languages,
            'certifications' => $certifications,
            'education' => $education,
            'work_experiences' => $workExperiences,
            'verification_doc' => $verificationDoc,
        ]);
    }

    /**
     * Build a TipTap-compatible rich-text bio from the plain text paragraphs,
     * mirroring the output of the RichTextEditor (RichTextEditor.vue): wrapped
     * <p> blocks, <strong>/<em> emphasis, and bullet lists from the skills.
     *
     * @param  array<string, mixed>  $consultantData
     */
    private function buildBioHtml(array $consultantData): string
    {
        $bioParagraphs = $consultantData['bio'] ?? [];
        $paragraphs = is_array($bioParagraphs) ? $bioParagraphs : [$bioParagraphs];

        $html = '';
        foreach ($paragraphs as $paragraph) {
            $paragraph = trim((string) $paragraph);
            if ($paragraph === '') {
                continue;
            }

            $paragraphHtml = e($paragraph);

            // Bold the leading field of expertise in the paragraph for visual emphasis.
            $paragraphHtml = preg_replace(
                '/^(.*?[Pp]rofesional di bidang [^.<]+)/',
                '<strong>$1</strong>',
                $paragraphHtml,
            ) ?? $paragraphHtml;

            $html .= "<p>{$paragraphHtml}</p>";
        }

        $skills = array_slice($consultantData['skills'] ?? [], 0, 5);
        if (! empty($skills)) {
            $html .= '<p><strong>Core expertise:</strong></p><ul>';
            foreach ($skills as $skill) {
                $html .= '<li>'.e($skill).'</li>';
            }
            $html .= '</ul>';
        }

        return $html;
    }

    private function resolveVerificationDoc(int $expertIndex): string
    {
        static $pdfFiles = null;

        if ($pdfFiles === null) {
            try {
                $allFiles = Storage::disk('s3-private')->allFiles();
                $pdfFiles = collect($allFiles)
                    ->filter(fn ($file) => str_ends_with(strtolower($file), '.pdf'))
                    ->values()
                    ->toArray();
            } catch (\Throwable) {
                $pdfFiles = [];
            }
        }

        if (! empty($pdfFiles)) {
            return $pdfFiles[$expertIndex % count($pdfFiles)];
        }

        return 'CV - (Narapatih) Kirdi Putra.pdf';
    }

    public function createDefaultAvailability(Expert $expert, int $expertIndex = 0): void
    {
        $schedules = [
            [
                'days' => [1, 2, 3, 4, 5],
                'start' => '09:00',
                'end' => '17:00',
            ],
            [
                'days' => [1, 2, 3, 4, 5, 6],
                'start' => '08:00',
                'end' => '16:00',
            ],
            [
                'days' => [2, 3, 4, 5, 6],
                'start' => '10:00',
                'end' => '18:00',
            ],
            [
                'days' => [1, 3, 5, 6],
                'start' => '13:00',
                'end' => '21:00',
            ],
            [
                'days' => [1, 2, 3, 4, 6],
                'start' => '08:30',
                'end' => '15:30',
            ],
            [
                'days' => [3, 4, 5, 6, 7],
                'start' => '10:00',
                'end' => '19:00',
            ],
        ];

        $schedule = $schedules[$expertIndex % count($schedules)];

        foreach ($schedule['days'] as $day) {
            ExpertAvailability::create([
                'expert_id' => $expert->id,
                'day_of_week' => $day,
                'start_time' => $schedule['start'],
                'end_time' => $schedule['end'],
                'is_available' => true,
            ]);
        }
    }

    public function generateEducation(string $primarySub = 'Consulting', int $expertIndex = 0): array
    {
        $universities = [
            'Universitas Indonesia',
            'Universitas Gadjah Mada',
            'Institut Teknologi Bandung',
            'Universitas Padjadjaran',
            'Universitas Airlangga',
            'Universitas Diponegoro',
        ];

        $masterDegrees = [
            "Magister {$primarySub}",
            'Magister Manajemen',
            'Master of Business Administration (MBA)',
            'Magister Psikologi',
        ];

        $bachelorDegrees = [
            "Sarjana {$primarySub}",
            'Sarjana Psikologi',
            'Sarjana Ekonomi',
            'Sarjana Ilmu Komunikasi',
            'Sarjana Teknik',
        ];

        $uni1 = $universities[$expertIndex % count($universities)];
        $uni2 = $universities[($expertIndex + 3) % count($universities)];

        $deg1 = $masterDegrees[$expertIndex % count($masterDegrees)];
        $deg2 = $bachelorDegrees[$expertIndex % count($bachelorDegrees)];

        $startYear1 = 2016 + ($expertIndex % 3);
        $endYear1 = $startYear1 + 2;

        $startYear2 = 2012 + ($expertIndex % 3);
        $endYear2 = $startYear2 + 4;

        return [
            [
                'institution' => $uni1,
                'degree' => $deg1,
                'start_year' => (string) $startYear1,
                'end_year' => (string) $endYear1,
            ],
            [
                'institution' => $uni2,
                'degree' => $deg2,
                'start_year' => (string) $startYear2,
                'end_year' => (string) $endYear2,
            ],
        ];
    }

    public function generateWorkExperiences(string $primarySub = 'Consulting', int $expertIndex = 0): array
    {
        $companies = [
            'PT Konekto Solusi Indonesia',
            'Nara Advisory & Partners',
            'Pusat Konseling & Advisory Indonesia',
            'Global Professional Consulting',
            'Lembaga Asesmen & Pengembangan SDM',
            'PT Sinergi Dinamika Indonesia',
        ];

        $comp1 = $companies[$expertIndex % count($companies)];
        $comp2 = $companies[($expertIndex + 2) % count($companies)];

        $startYear1 = 2020 + ($expertIndex % 2);
        $startYear2 = 2016 + ($expertIndex % 2);

        return [
            [
                'job_title' => "Senior {$primarySub} Specialist",
                'company_name' => $comp1,
                'start_year' => (string) $startYear1,
                'end_year' => '2024',
                'summary' => "Memimpin sesi konsultasi strategis dan pendampingan di bidang {$primarySub} untuk klien individu maupun organisasi.",
            ],
            [
                'job_title' => "Associate {$primarySub} Consultant",
                'company_name' => $comp2,
                'start_year' => (string) $startYear2,
                'end_year' => (string) $startYear1,
                'summary' => 'Bertanggung jawab merancang program bimbingan, melakukan evaluasi kebutuhan, dan memberikan rekomendasi praktis.',
            ],
        ];
    }

    public function createConsultationPackages(
        Expert $expert,
        Collection $pickedSubcategories,
        int $expertIndex
    ): void {
        $packageTemplates = ExpertData::getPackageTemplates();
        $priceOptions = ExpertData::getPackagePriceOptions();
        $preConsultationQuestionsPool = ExpertData::getPreConsultationQuestionsPool();

        foreach ($pickedSubcategories as $subIndex => $subCategory) {
            foreach ($packageTemplates as $templateIndex => $template) {
                $priceIndex = ($expertIndex + $subIndex + $templateIndex) % count($priceOptions);
                $price = $priceOptions[$priceIndex];

                $questionsIndex = ($expertIndex + $subIndex + $templateIndex) % count($preConsultationQuestionsPool);
                $questions = $preConsultationQuestionsPool[$questionsIndex];

                ConsultationPackage::create([
                    'expert_id' => $expert->id,
                    'subcategory_id' => $subCategory->id,
                    'name' => "{$subCategory->name} - {$template['name']}",
                    'description' => $template['description'],
                    'price' => $price,
                    'duration_minutes' => $template['duration_minutes'],
                    'pre_consultation_questions' => $questions,
                    'sort_order' => $template['sort_order'] ?? ($templateIndex + 1),
                    'is_active' => true,
                ]);
            }
        }
    }
}
