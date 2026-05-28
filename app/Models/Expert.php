<?php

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

class Expert extends Model
{
    use HasFactory, SoftDeletes;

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
            'certifications' => 'array',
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

        return Storage::disk('public')->url($this->verification_doc);
    }

    public function hasVerificationDoc(): bool
    {
        return $this->verification_doc !== null &&
            Storage::disk('public')->exists($this->verification_doc);
    }
}
