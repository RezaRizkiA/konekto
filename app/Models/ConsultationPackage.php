<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ConsultationPackage extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $attributes = [
        'duration_minutes' => 60,
        'is_active' => true,
        'sort_order' => 0,
    ];

    protected $fillable = [
        'expert_id',
        'subcategory_id',
        'name',
        'description',
        'duration_minutes',
        'price',
        'pre_consultation_questions',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'subcategory_id' => 'integer',
            'duration_minutes' => 'integer',
            'pre_consultation_questions' => 'array',
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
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

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function getFormattedPriceAttribute(): string
    {
        return 'Rp '.number_format((float) $this->price, 0, ',', '.');
    }
}
