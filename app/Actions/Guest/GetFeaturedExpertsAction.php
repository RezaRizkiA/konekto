<?php

declare(strict_types=1);

namespace App\Actions\Guest;

use App\Enums\ExpertStatus;
use App\Models\Expert;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class GetFeaturedExpertsAction
{
    /**
     * @return Collection<int, array{
     *     id: int,
     *     slug: string,
     *     name: string,
     *     title: string,
     *     price: string,
     *     startingPrice: float|null,
     *     rating: float,
     *     image: string|null,
     *     isTopRated: bool,
     *     isTrusted: bool,
     *     bio: string|null,
     * }>
     */
    public function execute(?string $categorySlug = null, int $limit = 10): Collection
    {
        $query = Expert::query()
            ->where('status', ExpertStatus::Approved)
            ->with([
                'user:id,name,avatar',
                'consultationPackages' => fn($query) => $query
                    ->active()
                    ->ordered()
                    ->select([
                        'id',
                        'expert_id',
                        'price',
                        'is_active',
                        'sort_order',
                    ]),
                'skills.subCategory.category:id,name,slug',
            ]);

        if ($categorySlug !== null && $categorySlug !== '') {
            $query->whereHas('skills.subCategory.category', function ($query) use ($categorySlug): void {
                $query->where('slug', $categorySlug);
            });
        }

        return $query
            ->orderByDesc('rating')
            ->limit($limit)
            ->get()
            ->map(function (Expert $expert): array {
                $startingPrice = $expert->consultationPackages->min('price');

                return [
                    'id' => $expert->id,
                    'slug' => $expert->slug,
                    'name' => $expert->user?->name ?? 'Unknown',
                    'title' => $expert->profession ?? 'Expert',
                    'price' => $startingPrice !== null
                        ? 'Mulai Rp ' . number_format((float) $startingPrice, 0, ',', '.')
                        : 'Harga belum tersedia',
                    'startingPrice' => $startingPrice !== null ? (float) $startingPrice : null,
                    'rating' => (float) ($expert->rating ?? 0),
                    'image' => $expert->user?->avatar,
                    'isTopRated' => (float) ($expert->rating ?? 0) >= 4.5,
                    'isTrusted' => (bool) $expert->is_trusted,
                    'bio' => $expert->bio !== null ? Str::limit($expert->bio, 100) : null,
                ];
            })
            ->values();
    }
}
