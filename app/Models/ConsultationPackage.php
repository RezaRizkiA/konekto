<?php

namespace App\Models;

use App\Enums\PackageTier;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ConsultationPackage extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $attributes = [
        'tier' => 'basic',
        'duration_minutes' => 60,
        'features' => '[]',
        'deliverables' => '[]',
    ];

    protected $fillable = [
        'expert_id',
        'subcategory_id',
        'tier',
        'name',
        'subtitle',
        'description',
        'duration_minutes',
        'price',
        'features',
        'revisions_count',
        'deliverables',
        'follow_up_days',
        'pre_consultation_questions',
        'is_popular',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'subcategory_id' => 'integer',
            'tier' => PackageTier::class,
            'duration_minutes' => 'integer',
            'features' => 'array',
            'revisions_count' => 'integer',
            'deliverables' => 'array',
            'follow_up_days' => 'integer',
            'pre_consultation_questions' => 'array',
            'price' => 'decimal:2',
            'is_popular' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function expert(): BelongsTo
    {
        return $this->belongsTo(Expert::class);
    }

    public function subCategory(): BelongsTo
    {
        return $this->belongsTo(SubCategory::class, 'subcategory_id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<PackageClickLog, $this>
     */
    public function clickLogs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PackageClickLog::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }

    public function scopePopular($query)
    {
        return $query->where('is_popular', true);
    }

    public function scopeTier($query, PackageTier|string $tier)
    {
        $value = $tier instanceof PackageTier ? $tier->value : $tier;

        return $query->where('tier', $value);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function getFormattedPriceAttribute(): string
    {
        return 'Rp '.number_format((float) $this->price, 0, ',', '.');
    }

    public function isBasic(): bool
    {
        return $this->tier === PackageTier::Basic;
    }

    public function isStandard(): bool
    {
        return $this->tier === PackageTier::Standard;
    }

    public function isAdvanced(): bool
    {
        return $this->tier === PackageTier::Advanced;
    }
}
