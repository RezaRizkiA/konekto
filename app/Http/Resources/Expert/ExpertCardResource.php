<?php

declare(strict_types=1);

namespace App\Http\Resources\Expert;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * @property-read \App\Models\Expert $resource
 * @return array<string, mixed>
 */
final class ExpertCardResource extends JsonResource
{

    public function toArray(Request $request): array
    {
        $startingPrice = $this->resource->consultationPackages
            ->filter(fn($package): bool => (bool) $package->is_active)
            ->min('price');

        return [
            'id' => $this->resource->id,
            'slug' => $this->resource->slug,
            'name' => $this->resource->user?->name ?? 'Unknown',
            'title' => $this->resource->profession ?? 'Expert',
            'price' => $startingPrice !== null
                ? 'Mulai Rp ' . number_format((float) $startingPrice, 0, ',', '.')
                : 'Harga belum tersedia',
            'startingPrice' => $startingPrice !== null ? (float) $startingPrice : null,
            'rating' => (float) ($this->resource->rating ?? 0),
            'image' => $this->resource->user?->avatar_url,
            'isTopRated' => (float) ($this->resource->rating ?? 0) >= 4.5,
            'isTrusted' => (bool) $this->resource->is_trusted,
            'bio' => $this->resource->bio !== null ? Str::limit($this->bio, 100) : null,
        ];
    }
}
