<?php

declare(strict_types=1);

namespace App\Actions\Experts\Onboarding;

use App\Enums\PackageDifficultyLevel;
use App\Models\ConsultationPackage;
use App\Models\Expert;
use App\Models\User;

final class SavePackagesAction
{
    public function handle(array $data, User $user): void
    {
        $expert = Expert::where('user_id', $user->id)->firstOrFail();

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
            $key = $package['key'];

            if ($package['is_active']) {
                ConsultationPackage::updateOrCreate(
                    ['expert_id' => $expert->id, 'key' => $key],
                    [
                        'name'             => $defaults[$key]['name'],
                        'subtitle'         => $defaults[$key]['subtitle'],
                        'difficulty_level' => PackageDifficultyLevel::from($key),
                        'price'            => $package['price'],
                        'features'         => $package['features'] ?? [],
                        'is_popular'       => $defaults[$key]['is_popular'],
                        'sort_order'       => $defaults[$key]['sort_order'],
                        'is_active'        => true,
                    ]
                );
            } else {
                ConsultationPackage::where('expert_id', $expert->id)
                    ->where('key', $key)
                    ->delete();
            }
        }
    }
}
