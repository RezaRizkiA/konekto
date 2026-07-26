<?php

declare(strict_types=1);

namespace App\Http\Resources\Expert;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

final class ExpertCardResource extends JsonResource
{
  /**
   * @return array<string, mixed>
   */
  public function toArray(Request $request): array
  {
    $startingPrice = $this->consultationPackages
      ->filter(fn ($package): bool => (bool) $package->is_active)
      ->min('price');

    return [
      'id' => $this->id,
      'slug' => $this->slug,
      'name' => $this->user?->name ?? 'Unknown',
      'title' => $this->profession ?? 'Expert',
      'price' => $startingPrice !== null
        ? 'Mulai Rp ' . number_format((float) $startingPrice, 0, ',', '.')
        : 'Harga belum tersedia',
      'startingPrice' => $startingPrice !== null ? (float) $startingPrice : null,
      'rating' => (float) ($this->rating ?? 0),
      'image' => $this->user?->avatar_url,
      'isTopRated' => (float) ($this->rating ?? 0) >= 4.5,
      'isTrusted' => (bool) $this->is_trusted,
      'bio' => $this->bio !== null ? Str::limit($this->bio, 100) : null,
      'category' => $this->skills->first()?->subCategory?->category?->name ?? null,
    ];
  }
}
