<?php

declare(strict_types=1);

namespace App\Actions\Experts\Onboarding;

use App\Models\ConsultationPackage;
use App\Models\Expert;
use App\Models\User;
use RuntimeException;

final class SavePackagesAction
{
    public function handle(array $data, User $user): void
    {
        $expert = Expert::where('user_id', $user->id)->firstOrFail();
        $subCategoryId = $expert->skills()
            ->whereNotNull('skills.sub_category_id')
            ->value('skills.sub_category_id');

        if ($subCategoryId === null) {
            throw new RuntimeException('Skills not set.');
        }

        $defaults = [
            'basic' => [
                'name'       => 'Basic Review',
                'subtitle'   => 'Untuk masalah ringan / pertanyaan spesifik',
                'sort_order' => 1,
                'is_popular' => false,
            ],
            'standard' => [
                'name'       => 'Standard Strategy',
                'subtitle'   => 'Untuk masalah sedang / butuh analisis',
                'sort_order' => 2,
                'is_popular' => true,
            ],
            'advanced' => [
                'name'       => 'Advanced Solution',
                'subtitle'   => 'Untuk masalah kompleks / butuh arahan mendalam',
                'sort_order' => 3,
                'is_popular' => false,
            ],
        ];

        foreach ($data['packages'] as $package) {
            $key = $package['tier'] ?? $package['key'];

            if (! isset($defaults[$key])) {
                continue;
            }

            if ($package['is_active']) {
                ConsultationPackage::updateOrCreate(
                    [
                        'expert_id' => $expert->id,
                        'subcategory_id' => $subCategoryId,
                        'tier' => $key,
                    ],
                    [
                        'name'             => $defaults[$key]['name'],
                        'subtitle'         => $defaults[$key]['subtitle'],
                        'duration_minutes' => $package['duration_minutes'] ?? 60,
                        'price'            => $package['price'],
                        'features'         => $package['features'] ?? [],
                        'is_popular'       => $defaults[$key]['is_popular'],
                        'sort_order'       => $defaults[$key]['sort_order'],
                        'is_active'        => true,
                    ]
                );
            } else {
                ConsultationPackage::where('expert_id', $expert->id)
                    ->where('subcategory_id', $subCategoryId)
                    ->where('tier', $key)
                    ->delete();
            }
        }
    }
}
