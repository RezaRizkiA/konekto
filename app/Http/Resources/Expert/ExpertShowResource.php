<?php

declare(strict_types=1);

namespace App\Http\Resources\Expert;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ExpertShowResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->user?->name ?? 'Unknown',
            'avatar' => $this->user?->avatar,
            'title' => $this->profession ?? 'Expert',
            'bio' => $this->bio ?? '',
            'rating' => (float) ($this->rating ?? 0),
            'totalReviews' => (int) $this->total_reviews,
            'totalAppointments' => (int) $this->total_appointments,
            'yearsOfExperience' => (int) ($this->years_of_experience ?? 0),

            'linkedinUrl' => $this->linkedin_url,
            'portfolioUrl' => $this->portfolio_url,
            'isTrusted' => (bool) $this->is_trusted,
            'availabilityStatus' => $this->availability_status?->value,
            'languages' => $this->languages ?? [],
            'certifications' => $this->certifications ?? [],
            'skillsBySubcategory' => $this->skills
                ->filter(fn ($skill) => $skill->subCategory !== null)
                ->groupBy(fn ($skill) => $skill->subCategory->name)
                ->map(fn ($skills) => $skills->pluck('name')->values()->toArray())
                ->toArray(),
            'skills' => $this->skills->map(fn ($skill) => [
                'id' => $skill->id,
                'name' => $skill->name,
                'slug' => $skill->slug,
                'subcategoryId' => $skill->sub_category_id,
                'subcategoryName' => $skill->subCategory?->name,
                'subcategorySlug' => $skill->subCategory?->slug,
                'categorySlug' => $skill->subCategory?->category?->slug,
            ])->values()->toArray(),
            'subCategories' => $this->skills
                ->map(fn ($skill) => $skill->subCategory?->name)
                ->filter()
                ->unique()
                ->values()
                ->toArray(),
            'categories' => $this->skills
                ->map(fn ($skill) => $skill->subCategory?->category?->name)
                ->filter()
                ->unique()
                ->values()
                ->toArray(),
            'reviews' => $this->reviews->map(fn ($review) => [
                'id' => $review->id,
                'user' => $review->is_anonymous ? 'Anonymous' : ($review->user?->name ?? 'Anonymous'),
                'avatar' => $review->is_anonymous ? null : $review->user?->avatar,
                'rating' => (float) $review->rating,
                'comment' => $review->comment ?? '',
                'date' => $review->created_at?->diffForHumans(),
            ])->values()->toArray(),
        ];
    }
}
