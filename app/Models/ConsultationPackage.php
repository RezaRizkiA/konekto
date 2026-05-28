<?php

namespace App\Models;

use App\Enums\PackageDifficultyLevel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsultationPackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'expert_id',
        'key',
        'name',
        'subtitle',
        'description',
        'difficulty_level',
        'duration_minutes',
        'price',
        'features',
        'is_popular',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'difficulty_level' => PackageDifficultyLevel::class,
            'features' => 'array',
            'duration_minutes' => 'integer',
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

    public function scopeDifficulty($query, PackageDifficultyLevel|string $level)
    {
        $value = $level instanceof PackageDifficultyLevel ? $level->value : $level;

        return $query->where('difficulty_level', $value);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function getDurationLabelAttribute(): string
    {
        if ($this->duration_minutes < 60) {
            return "{$this->duration_minutes} Menit";
        }

        $hours = $this->duration_minutes / 60;

        return ($hours == (int) $hours)
            ? ((int) $hours).' Jam'
            : number_format($hours, 1).' Jam';
    }

    public function getFormattedPriceAttribute(): string
    {
        return 'Rp '.number_format((float) $this->price, 0, ',', '.');
    }

    public function isBasic(): bool
    {
        return $this->difficulty_level === PackageDifficultyLevel::Basic;
    }

    public function isStandard(): bool
    {
        return $this->difficulty_level === PackageDifficultyLevel::Standard;
    }

    public function isAdvanced(): bool
    {
        return $this->difficulty_level === PackageDifficultyLevel::Advanced;
    }
}
