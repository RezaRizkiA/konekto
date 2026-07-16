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
        // Structure: service families -> bookable domains -> skills/topics.
        $data = [
            'Konseling & Terapi' => [
                'Psychological Counseling' => [
                    'Cognitive Behavioral Therapy',
                    'Acceptance & Commitment Therapy',
                    'Person-Centered Therapy',
                    'Narrative therapy',
                    'Solution-Focused Brief Therapy',
                    'Psychoeducation',
                    'Mental health',
                    'Trauma',
                    'Phobia',
                    'Disorder',
                    'Mental status assessment',
                    'Psychological tests',
                    'Case formulation',
                    'Risk assessment',
                    'Differential diagnosis',
                    'Crisis intervention',
                    'Case management',
                    'Community mental health',
                    'Listening & Empathic communication',
                    'Boundary setting',
                ],
                'Hypnotherapy' => [
                    'Clinical Hypnotherapy',
                    'Neuro-Linguistic Programming',
                    'Mindfulness-Based Cognitive Therapy',
                    'Eye Movement Desensitization and Reprocessing',
                    'Art therapy',
                    'Play therapy',
                ],
            ],

            'Coaching' => [
                'Business/Career Coaching' => [
                    'Strategic planning & Visioning',
                    'Business model analysis',
                    'Risk management',
                    'Performance monitoring',
                    'Team motivation & Leadership',
                    'Conflict resolution',
                    'Delegation & supervision',
                    'Change management',
                    'One-on-one coaching & Mentoring',
                    'Career guidance',
                    'Growth mindset facilitation',
                    'Negotiation & Sales conversion',
                    'Sales funnel management',
                    'Market analysis & Brand positioning',
                    'Digital marketing',
                    'Talent acquisition & HR development',
                    'Performance appraisal',
                ],
            ],

            'Konsultasi Ahli / Advisory' => [
                'Financial' => [
                    'Personal Budgeting & saving',
                    'Debt & Insurance planning',
                    'Retirement planning',
                    'Fundamental & Technical investment analysis',
                    'Portfolio management & Asset allocation',
                    'Corporate Capital structure optimization',
                    'Valuation methods',
                    'M&A analysis',
                    'Financial modeling & forecasting',
                    'Cost control & Cash flow management',
                    'IFRS/GAAP standards',
                    'Internal & External audit procedures',
                    'Forensic accounting',
                    'Financial Risk Management',
                ],
                'Taxes' => [
                    'Personal Tax planning & compliance',
                    'Corporate tax compliance',
                    'Transfer pricing',
                    'International taxation',
                    'Tax dispute resolution',
                    'VAT & customs law',
                    'Import/export documentation & Customs clearance',
                    'Trade compliance & Incoterms',
                ],
                'Health & Nutrition' => [
                    'Patient assessment & Clinical documentation',
                    'Vital sign monitoring',
                    'Patient education',
                    'Nutritional assessment & Dietary planning',
                    'Weight & Clinical nutrition management',
                    'Sports nutrition',
                    'Epidemiology & Health promotion',
                    'Physiotherapy techniques',
                    'Occupational & Speech therapy',
                    'Functional rehabilitation',
                ],
            ],
        ];

        $displayOrder = 0;

        foreach ($data as $catName => $subCats) {
            // 1. Buat Category
            $category = Category::firstOrCreate(
                ['slug' => Str::slug($catName)],
                [
                    'name' => $catName,
                    'is_active' => true,
                    'display_order' => $displayOrder++,
                ]
            );

            foreach ($subCats as $subCatName => $skills) {
                // 2. Buat Sub Category
                $subCategory = SubCategory::firstOrCreate(
                    ['slug' => Str::slug($subCatName)],
                    [
                        'category_id' => $category->id,
                        'name' => $subCatName,
                        'is_active' => true,
                    ]
                );

                foreach ($skills as $skillName) {
                    // 3. Buat Skills
                    Skill::firstOrCreate(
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
    }
}
