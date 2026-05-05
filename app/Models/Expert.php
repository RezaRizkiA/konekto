<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Expert extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'slug',
        'current_position',
        'linkedin_url',
        'portfolio_url',
        'cv_file',
        'years_of_experience',
        'bio',
        'detailed_experience',
        'hourly_rate',
        'education',
        'certifications',
        'languages',
        'availability_status',
        'rating',
        'total_appointments',
        'total_reviews',
        'status',
        'suspension_reason',
        'timezone',
        'verified_at',
        'suspended_at',
        'is_verified',
    ];

    protected function casts(): array
    {
        return [
            'hourly_rate' => 'decimal:2',
            'rating' => 'decimal:2',
            'certifications' => 'array',
            'languages' => 'array',
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
            'suspended_at' => 'datetime',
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

    public function availability(): HasMany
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

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'expert_skills', 'expert_id', 'skill_id')
            ->join('skills', 'expert_skills.skill_id', '=', 'skills.id')
            ->join('sub_categories', 'skills.sub_category_id', '=', 'sub_categories.id')
            ->join('categories', 'sub_categories.category_id', '=', 'categories.id')
            ->select('categories.*')
            ->distinct();
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }

    public function scopeAvailable($query)
    {
        return $query->where('availability_status', 'available');
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isAvailable(): bool
    {
        return $this->availability_status === 'available';
    }

    public function primaryBankAccount()
    {
        return $this->bankAccounts()->where('is_primary', true)->first();
    }

    public function updateRating(): void
    {
        $this->rating = $this->reviews()->avg('rating');
        $this->total_reviews = $this->reviews()->count();
        $this->save();
    }

    public function getCvUrlAttribute(): ?string
    {
        if (!$this->cv_file) {
            return null;
        }

        return Storage::disk('public')->url($this->cv_file);
    }

    public function hasCv(): bool
    {
        return $this->cv_file !== null &&
            Storage::disk('public')->exists($this->cv_file);
    }
}
