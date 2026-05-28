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
        // Data Struktur: Category -> Sub Categories -> Skills
        $data = [
            'Psychological Counseling' => [
                'Psychological Fundamental' => [
                    'Psychological model (CBT, Psychodynamic, Humanistic, etc.)',
                    'Mental health',
                    'Code of ethics',
                    'Confidentiality',
                    'Social sensitivity',
                    'Trauma',
                    'Phobia',
                    'Disorder',
                ],
                'Counseling Skills' => [
                    'Listening',
                    'Empathic',
                    'Questioning',
                    'Clarification',
                    'Summarization',
                    'Goal-setting',
                ],
                'Assessment & Diagnosis' => [
                    'Mental status',
                    'Psychological tests',
                    'Case formulation',
                    'Risk assessment (self-harm, suicide, abuse)',
                    'Differential diagnosis',
                ],
                'Intervention' => [
                    'Cognitive Behavioral Therapy (CBT)',
                    'Acceptance & Commitment Therapy (ACT)',
                    'Person-Centered Therapy (PCT)',
                    'Narrative therapy',
                    'Solution-Focused Brief Therapy (SFBT)',
                    'Psychoeducation',
                ],
                'Communication & Relational' => [
                    'Building connection',
                    'Verbal communication',
                    'Non-verbal communication',
                    'Managing transference',
                    'Boundary setting',
                    'Feedback delivery',
                ],
                'Mental Health (Clinical)' => [
                    'Psychiatric assessment',
                    'Psychopharmacology',
                    'Crisis intervention',
                    'Case management',
                    'Community mental health',
                ],
            ],

            'Hypnotherapy' => [
                'Hypnotherapy Techniques' => [
                    'Hypnotherapy',
                    'Clinical Hypnotherapy',
                    'Neuro-Linguistic Programming (NLP)',
                    'Mindfulness-Based Cognitive Therapy (MBCT)',
                    'Eye Movement Desensitization and Reprocessing (EMDR)',
                ],
                'Complementary Therapy' => [
                    'Art therapy',
                    'Play therapy',
                    'Narrative therapy',
                    'Psychoeducation',
                ],
                'Foundational Support Skills' => [
                    'Listening',
                    'Empathic',
                    'Building connection',
                    'Boundary setting',
                    'Goal-setting',
                ],
            ],

            'Business/Career Coaching' => [
                'Strategic Management' => [
                    'Strategic planning',
                    'Visioning & goal setting',
                    'Business model analysis',
                    'Risk management',
                    'Performance monitoring',
                ],
                'Leadership & Teamwork' => [
                    'Team motivation',
                    'Conflict resolution',
                    'Delegation & supervision',
                    'Coaching & mentoring',
                    'Change management',
                ],
                'Coaching & Mentoring' => [
                    'One-on-one coaching',
                    'Goal-oriented mentoring',
                    'Behavioral coaching',
                    'Career guidance',
                    'Growth mindset facilitation',
                ],
                'Sales & Business Development' => [
                    'Negotiation & closing',
                    'Prospecting & lead conversion',
                    'Sales funnel management',
                    'Relationship management',
                    'Key account handling',
                ],
                'Marketing & Branding' => [
                    'Market analysis',
                    'Digital marketing',
                    'Brand positioning',
                    'Customer segmentation',
                    'Marketing campaign planning',
                ],
                'Human Resource' => [
                    'Talent acquisition',
                    'Employee development',
                    'Performance appraisal',
                    'Industrial relations',
                    'Compensation & benefits',
                ],
            ],

            'Financial' => [
                'Personal Finance' => [
                    'Budgeting & saving',
                    'Debt management',
                    'Insurance planning',
                    'Retirement planning',
                    'Financial goal setting',
                ],
                'Investment Analysis' => [
                    'Fundamental analysis',
                    'Technical analysis',
                    'Portfolio management',
                    'Asset allocation',
                    'Risk-return assessment',
                ],
                'Corporate Finance' => [
                    'Capital structure optimization',
                    'Valuation methods (DCF, comparable)',
                    'M&A analysis',
                    'Working capital management',
                    'Financial modeling',
                ],
                'Financial Reporting & Accounting' => [
                    'Financial reporting',
                    'Budgeting & forecasting',
                    'Cost control',
                    'Cash flow management',
                    'Financial statement analysis',
                ],
                'Accounting & Audit' => [
                    'IFRS/GAAP standards',
                    'Internal audit',
                    'External audit procedures',
                    'Forensic accounting',
                    'Management accounting',
                ],
                'Financial Risk Management' => [
                    'Market risk',
                    'Credit risk',
                    'Operational risk',
                    'Hedging strategies',
                    'Stress testing',
                ],
            ],

            'Taxes' => [
                'Personal Taxation' => [
                    'Tax planning',
                    'Tax reporting',
                    'Tax compliance',
                    'Financial goal setting (tax-efficient)',
                ],
                'Corporate Taxation' => [
                    'Corporate tax compliance',
                    'Transfer pricing',
                    'International taxation',
                    'Financial regulation',
                ],
                'Tax Law & Dispute' => [
                    'Tax dispute resolution',
                    'VAT & customs law',
                    'Tax compliance',
                    'Transfer pricing (legal)',
                ],
                'Trade & Customs' => [
                    'Import/export documentation',
                    'Customs clearance',
                    'Trade compliance',
                    'Incoterms',
                    'Tariff classification',
                ],
            ],

            'Health/Nutrition' => [
                'Clinical Skills' => [
                    'Patient assessment',
                    'Physical examination',
                    'Medical history taking',
                    'Diagnosis formulation',
                    'Clinical documentation',
                ],
                'Nursing & Patient Care' => [
                    'Wound care & dressing',
                    'Vital sign monitoring',
                    'Patient education',
                    'IV therapy',
                    'Infection control',
                ],
                'Nutrition & Wellness' => [
                    'Nutritional assessment',
                    'Dietary planning & meal design',
                    'Weight management',
                    'Sports nutrition',
                    'Clinical nutrition',
                ],
                'Public Health & Prevention' => [
                    'Epidemiology',
                    'Health promotion & prevention',
                    'Community health assessment',
                    'Disease surveillance',
                    'Health policy advocacy',
                ],
                'Rehabilitation' => [
                    'Physiotherapy techniques',
                    'Occupational therapy',
                    'Speech & language therapy',
                    'Functional rehabilitation',
                    'Assistive device training',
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
