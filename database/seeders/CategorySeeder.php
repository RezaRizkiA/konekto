<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;
use App\Models\SubCategory;
use App\Models\Skill;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        // Data Struktur: Category -> Sub Categories -> Skills
        $data = [
            'Technology' => [
                'Software & SaaS' => ['Cloud Architecture', 'DevOps', 'Cybersecurity', 'Full Stack Development', 'AI & Machine Learning', 'API Integration'],
                'Hardware & Electronics' => ['Semiconductors', 'IoT Devices', 'Embedded Systems', 'Consumer Electronics', 'PCB Design'],
                'IT Infrastructure' => ['Network Administration', 'Data Center Management', 'Enterprise ERP (SAP/Oracle)', 'Database Management'],
                'Emerging Tech' => ['Blockchain', 'Web3', 'AR/VR', 'Quantum Computing', 'Robotics'],
            ],
            'Medical Devices & Diagnostics' => [
                'Medical Equipment' => ['Surgical Robotics', 'Imaging Systems (MRI/CT)', 'Patient Monitoring', 'Prosthetics'],
                'Diagnostics' => ['In-Vitro Diagnostics', 'Molecular Diagnostics', 'Point-of-Care Testing'],
                'Regulatory & Quality' => ['FDA Compliance', 'ISO 13485', 'Clinical Trials Management', 'Medical Device Reporting'],
            ],
            'Pharmaceuticals & Biotechnology' => [
                'Drug Discovery' => ['Small Molecule', 'Biologics', 'Gene Therapy', 'Vaccine Development'],
                'Clinical Development' => ['Clinical Operations', 'Pharmacovigilance', 'Biostatistics', 'Regulatory Affairs (Pharma)'],
                'Commercialization' => ['Market Access', 'Pricing & Reimbursement', 'Pharma Supply Chain', 'Medical Affairs'],
            ],
            'Industrials' => [
                'Manufacturing' => ['Lean Six Sigma', 'Supply Chain Optimization', 'Factory Automation', 'Quality Control'],
                'Energy & Utilities' => ['Renewable Energy', 'Oil & Gas Upstream', 'Power Grid Management', 'Sustainability Strategy'],
                'Aerospace & Defense' => ['Avionics', 'Defense Contracting', 'Aircraft Maintenance', 'Space Systems'],
                'Chemicals' => ['Petrochemicals', 'Specialty Chemicals', 'Agrochemicals', 'Polymer Science'],
            ],
            'Consumer Goods' => [
                'Food & Beverage' => ['Food Safety', 'FMCG Product Development', 'Sustainable Packaging', 'Restaurant Chains'],
                'Retail & E-commerce' => ['D2C Strategy', 'Omnichannel Retail', 'Merchandising', 'Inventory Management'],
                'Apparel & Fashion' => ['Textile Sourcing', 'Fashion Design', 'Luxury Brand Management'],
            ],
            'Payments & Insurance' => [
                'FinTech' => ['Payment Gateways', 'Digital Wallets', 'Lending Platforms', 'Fraud Detection'],
                'Insurance' => ['Actuarial Science', 'Underwriting', 'Claims Management', 'InsurTech', 'Risk Assessment'],
                'Banking' => ['Retail Banking', 'Corporate Banking', 'Trade Finance', 'Regulatory Compliance (KYC/AML)'],
            ],
            'Finance' => [
                'Capital Markets' => ['IPO Strategy', 'Equity Research', 'Fixed Income', 'Derivatives'],
                'Private Equity & VC' => ['Due Diligence', 'Deal Sourcing', 'Valuation', 'Portfolio Management'],
                'Asset Management' => ['Hedge Fund Strategy', 'Wealth Management', 'Asset Allocation'],
            ],
            'Professional Services' => [
                'Consulting' => ['Strategy Consulting', 'Operations Consulting', 'HR Consulting', 'Change Management'],
                'Advertising & PR' => ['Brand Strategy', 'Crisis Communications', 'Digital Marketing', 'SEO/SEM', 'Social Media Strategy'],
                'Legal Services' => ['Corporate Law', 'Intellectual Property', 'M&A Law', 'Labor Law'],
            ],
            'Law Firms & Expert Witness' => [
                'Litigation Support' => ['Forensic Accounting', 'Economic Damages', 'Computer Forensics'],
                'Expert Witness' => ['Patent Infringement', 'Medical Malpractice', 'Product Liability'],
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
