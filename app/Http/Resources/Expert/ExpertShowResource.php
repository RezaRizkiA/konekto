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
            'id' => $this->resource->id,
            'slug' => $this->resource->slug,
            'name' => $this->resource->user?->name ?? 'Unknown',
            'avatar' => $this->resource->user?->avatar_url,
            'title' => $this->resource->profession ?? 'Expert',
            'bio' => $this->resource->bio ?? '',
            'rating' => (float) ($this->resource->rating ?? 0),
            'totalReviews' => (int) $this->resource->total_reviews,
            'totalAppointments' => (int) $this->resource->total_appointments,
            'yearsOfExperience' => (int) ($this->resource->years_of_experience ?? 0),

            'linkedinUrl' => $this->resource->linkedin_url,
            'portfolioUrl' => $this->resource->portfolio_url,
            'isTrusted' => (bool) $this->resource->is_trusted,
            'availabilityStatus' => $this->resource->availability_status?->value,
            'languages' => $this->resource->languages ?? [],
            'certifications' => $this->resource->certifications ?? [],
            'education' => $this->resource->education ?? [],
            'workExperiences' => $this->resource->work_experiences ?? [],
            'skillsBySubcategory' => $this->resource->skills
                ->filter(fn ($skill) => $skill->subCategory !== null)
                ->groupBy(fn ($skill) => $skill->subCategory->name)
                ->map(fn ($skills) => $skills->pluck('name')->values()->toArray())
                ->toArray(),
            'skills' => $this->resource->skills->map(fn ($skill) => [
                'id' => $skill->id,
                'name' => $skill->name,
                'slug' => $skill->slug,
                'subcategoryId' => $skill->sub_category_id,
                'subcategoryName' => $skill->subCategory?->name,
                'subcategorySlug' => $skill->subCategory?->slug,
                'categorySlug' => $skill->subCategory?->category?->slug,
            ])->values()->toArray(),
            'subCategories' => $this->resource->skills
                ->map(fn ($skill) => $skill->subCategory?->name)
                ->filter()
                ->unique()
                ->values()
                ->toArray(),
            'categories' => $this->resource->skills
                ->map(fn ($skill) => $skill->subCategory?->category?->name)
                ->filter()
                ->unique()
                ->values()
                ->toArray(),
            'reviews' => $this->resource->reviews->map(fn ($review) => [
                'id' => $review->id,
                'user' => $review->is_anonymous ? 'Anonymous' : ($review->user?->name ?? 'Anonymous'),
                'avatar' => $review->is_anonymous ? null : $review->user?->avatar_url,
                'rating' => (float) $review->rating,
                'comment' => $review->comment ?? '',
                'date' => $review->created_at?->diffForHumans(),
            ])->values()->toArray(),
        ];
    }
}
