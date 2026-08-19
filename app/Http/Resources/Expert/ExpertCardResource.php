<?php

declare(strict_types=1);

namespace App\Http\Resources\Expert;

use App\Models\Expert;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * @property-read Expert $resource
 *
 * @return array<string, mixed>
 */
final class ExpertCardResource extends JsonResource
{
    private function plainTextBio(): string
    {
        $bio = trim(html_entity_decode(
            strip_tags((string) $this->resource->bio),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8',
        ));

        return (string) preg_replace('/\s+/', ' ', $bio);
    }

    public function toArray(Request $request): array
    {
        $startingPrice = $this->resource->consultationPackages
            ->filter(fn ($package): bool => (bool) $package->is_active)
            ->min('price');

        return [
            'id' => $this->resource->id,
            'slug' => $this->resource->slug,
            'name' => $this->resource->user?->name ?? 'Unknown',
            'title' => $this->resource->profession ?? 'Expert',
            'price' => $startingPrice !== null
                ? 'Mulai Rp '.number_format((float) $startingPrice, 0, ',', '.')
                : 'Harga belum tersedia',
            'rating' => (float) ($this->resource->rating ?? 0),
            'image' => $this->resource->user?->avatar_url,
            'isTrusted' => (bool) $this->resource->is_trusted,
            'bio' => $this->resource->bio !== null
                ? Str::limit($this->plainTextBio(), 100)
                : null,
        ];
    }
}
