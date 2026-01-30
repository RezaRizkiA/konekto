<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expert extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'slug',
        'bio',
        'hourly_rate',
        'availability_status',
        'rating',
        'total_appointments',
        'total_reviews',
        'years_of_experience',
        'education',
        'certifications',
        'status',
        'suspension_reason',
        'languages',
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

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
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

    public function isActive(): bool
    {
        return $this->status === 'active';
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
}
