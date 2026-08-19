<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Skill;
use App\Models\SubCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $data = $this->getDefaultTaxonomy();

        $displayOrder = 0;

        foreach ($data as $catName => $subCats) {
            // 1. Buat / Update Category
            $category = Category::updateOrCreate(
                ['slug' => Str::slug($catName)],
                [
                    'name' => $catName,
                    'is_active' => true,
                    'display_order' => $displayOrder++,
                ]
            );

            $subDisplayOrder = 0;
            foreach ($subCats as $subCatName => $skills) {
                // 2. Buat / Update Sub Category
                $subCategory = SubCategory::updateOrCreate(
                    ['slug' => Str::slug($subCatName)],
                    [
                        'category_id' => $category->id,
                        'name' => $subCatName,
                        'is_active' => true,
                        'display_order' => $subDisplayOrder++,
                    ]
                );

                foreach ($skills as $skillName) {
                    // 3. Buat / Update Skills
                    Skill::updateOrCreate(
                        ['slug' => Str::slug($skillName)],
                        [
                            'sub_category_id' => $subCategory->id,
                            'name' => $skillName,
                            'is_active' => true,
                        ]
                    );
                }
            }
        }

        // Clean up obsolete categories, subcategories, and skills not in current taxonomy
        $validCatSlugs = array_map(fn ($k) => Str::slug($k), array_keys($data));
        Category::whereNotIn('slug', $validCatSlugs)->delete();

        $validSubCatSlugs = [];
        foreach ($data as $cat) {
            foreach (array_keys($cat) as $sub) {
                $validSubCatSlugs[] = Str::slug($sub);
            }
        }
        SubCategory::whereNotIn('slug', $validSubCatSlugs)->delete();

        $validSkillSlugs = [];
        foreach ($data as $cat) {
            foreach ($cat as $sub => $skills) {
                foreach ($skills as $sk) {
                    $validSkillSlugs[] = Str::slug($sk);
                }
            }
        }
        Skill::whereNotIn('slug', $validSkillSlugs)->delete();
    }

    protected function getDefaultTaxonomy(): array
    {
        return [
            'Career & Professional' => [
                'Career Consultation' => [
                    'Career Planning',
                    'Career Transition',
                    'Career Roadmap',
                    'Promotion Preparation',
                    'Career Decision Making',
                ],
                'Interview & Professional Preparation' => [
                    'Job Interview Preparation',
                    'CV & Professional Profile',
                    'Personal Branding',
                    'Interview Communication',
                    'Professional Grooming',
                ],
                'Talent & Competency Consultation' => [
                    'Talent Mapping',
                    'Assessment Result Review',
                    'Competency Gap Analysis',
                    'Individual Development Plan',
                    'Strength-Based Development',
                ],
            ],
            'Leadership & Personal Development' => [
                'Leadership Consultation' => [
                    'Self Leadership',
                    'Situational Leadership',
                    'Transformational Leadership',
                    'Delegation & Team Management',
                    'Decision Making & Problem Solving',
                    'Leadership Communication',
                ],
                'Personal Development Consultation' => [
                    'Emotional Intelligence',
                    'Self Confidence',
                    'Positive Mindset & Motivation',
                    'Stress Management',
                    'Mindfulness',
                    'Neuro-Linguistic Programming (NLP)',
                    'Self Development',
                ],
            ],
            'Communication' => [
                'Communication Consultation' => [
                    'Public Speaking',
                    'Presentation Skills',
                    'Assertive Communication',
                    'Negotiation',
                    'Professional Communication',
                    'Conflict Communication',
                ],
            ],
            'Business & Financial' => [
                'Business Coaching' => [
                    'SME Business Coaching',
                    'Entrepreneurship',
                    'Startup Mentoring',
                    'Business Development',
                    'Sales Strategy',
                    'Business Decision Making',
                ],
                'Financial Consultation' => [
                    'Personal Financial Planning',
                    'Financial Goal Planning',
                    'Personal Financial Risk & Insurance',
                    'Retirement Financial Planning',
                ],
                'Tax Consultation' => [
                    'Personal Tax Consultation',
                    'Tax Planning',
                    'Tax Filing & Reporting',
                ],
            ],
            'Wellbeing' => [
                'Psychological Counseling' => [
                    'Stress & Emotional Concerns',
                    'Personal Adjustment',
                    'Personal Counseling',
                    'Self Development Counseling',
                ],
                'Hypnotherapy' => [
                    'General Hypnotherapy',
                    'Hypnotherapy for Stress Management',
                    'Hypnotherapy for Emotional Regulation',
                    'Hypnotherapy for Habit Change',
                    'Hypnotherapy for Self-Confidence',
                    'Hypnotherapy for Self Transformation',
                ],
                'Health & Nutrition Consultation' => [
                    'Nutrition Consultation',
                    'Healthy Lifestyle Planning',
                    'Personal Wellbeing',
                ],
            ],
        ];
    }
}
