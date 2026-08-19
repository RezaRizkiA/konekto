<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AvailabilityStatus;
use App\Enums\ExpertStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Laravel\Scout\Searchable;

class Expert extends Model
{
    use HasFactory, Searchable, SoftDeletes;

    protected $fillable = [
        'user_id',
        'slug',
        'profession',
        'linkedin_url',
        'portfolio_url',
        'verification_doc',
        'years_of_experience',
        'bio',
        'education',
        'certifications',
        'work_experiences',
        'languages',

        'availability_status',
        'rating',
        'total_appointments',
        'total_reviews',
        'status',
        'suspension_reason',
        'approved_at',
        'suspended_at',
        'is_trusted',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'decimal:2',
            'education' => 'array',
            'certifications' => 'array',
            'work_experiences' => 'array',
            'languages' => 'array',

            'is_trusted' => 'boolean',
            'approved_at' => 'datetime',
            'suspended_at' => 'datetime',
            'status' => ExpertStatus::class,
            'availability_status' => AvailabilityStatus::class,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'expert_skills')
            ->withTimestamps();
    }

    public function availabilities(): HasMany
    {
        return $this->hasMany(ExpertAvailability::class);
    }

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(ExpertBankAccount::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function consultationPackages(): HasMany
    {
        return $this->hasMany(ConsultationPackage::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeApproved($query)
    {
        return $query->where('status', ExpertStatus::Approved);
    }

    public function scopeTrusted($query)
    {
        return $query->where('is_trusted', true);
    }

    public function scopeAvailable($query)
    {
        return $query->where('availability_status', AvailabilityStatus::Available);
    }

    /*
    |--------------------------------------------------------------------------
    | Search
    |--------------------------------------------------------------------------
    */

    public function shouldBeSearchable(): bool
    {
        return $this->status === ExpertStatus::Approved;
    }

    /**
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        $this->loadMissing([
            'user:id,name',
            'skills.subCategory.category',
            'consultationPackages' => fn ($query) => $query->active(),
        ]);

        $skills = $this->skills->filter(fn (Skill $skill): bool => $skill->is_active);
        $subCategories = $skills
            ->map(fn (Skill $skill) => $skill->subCategory)
            ->filter(fn ($subCategory): bool => $subCategory !== null && (bool) $subCategory->is_active)
            ->unique('id')
            ->values();
        $categories = $subCategories
            ->map(fn ($subCategory) => $subCategory->category)
            ->filter(fn ($category): bool => $category !== null && (bool) $category->is_active)
            ->unique('id')
            ->values();

        $minPrice = $this->consultationPackages
            ->filter(fn (ConsultationPackage $package): bool => $package->is_active)
            ->min('price');
        $minPrice = $minPrice !== null ? (float) $minPrice : null;

        return [
            'expert_name' => $this->user?->name,
            'profession' => $this->profession,
            'bio' => $this->bio,
            'skill_names' => $skills->pluck('name')->values()->toArray(),
            'subcategory_names' => $subCategories->pluck('name')->values()->toArray(),
            'category_names' => $categories->pluck('name')->values()->toArray(),
            'status' => $this->status?->value,
            'skill_slugs' => $skills->pluck('slug')->values()->toArray(),
            'subcategory_slugs' => $subCategories->pluck('slug')->values()->toArray(),
            'category_slugs' => $categories->pluck('slug')->values()->toArray(),
            'skill_ids' => $skills->pluck('id')->map(fn ($id): int => (int) $id)->values()->toArray(),
            'subcategory_ids' => $subCategories->pluck('id')->map(fn ($id): int => (int) $id)->values()->toArray(),
            'category_ids' => $categories->pluck('id')->map(fn ($id): int => (int) $id)->values()->toArray(),
            'rating' => (float) ($this->rating ?? 0),
            'total_reviews' => (int) ($this->total_reviews ?? 0),
            'has_active_package' => $minPrice !== null,
            'min_price' => $minPrice,
            'price_sort_asc' => $minPrice ?? 999999999.0,
            'price_sort_desc' => $minPrice ?? -1.0,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function isApproved(): bool
    {
        return $this->status === ExpertStatus::Approved;
    }

    public function isAvailable(): bool
    {
        return $this->availability_status === AvailabilityStatus::Available;
    }

    public function primaryBankAccount(): ?ExpertBankAccount
    {
        return $this->bankAccounts()->where('is_primary', true)->first();
    }

    public function updateRating(): void
    {
        $this->rating = $this->reviews()->avg('rating') ?? 0;
        $this->total_reviews = $this->reviews()->count();
        $this->save();
    }

    public function getVerificationDocUrlAttribute(): ?string
    {
        if (! $this->verification_doc) {
            return null;
        }

        if (\Illuminate\Support\Str::startsWith($this->verification_doc, ['http://', 'https://'])) {
            return $this->verification_doc;
        }

        if (Storage::disk('s3-private')->exists($this->verification_doc)) {
            return Storage::disk('s3-private')->temporaryUrl($this->verification_doc, now()->addMinutes(60));
        }

        return Storage::disk('public')->url($this->verification_doc);
    }

    public function hasVerificationDoc(): bool
    {
        if (! $this->verification_doc) {
            return false;
        }

        return Storage::disk('s3-private')->exists($this->verification_doc) ||
            Storage::disk('public')->exists($this->verification_doc);
    }
}
