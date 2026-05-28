<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'icon',
        'description',
        'display_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'display_order' => 'integer',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function subCategories(): HasMany
    {
        return $this->hasMany(SubCategory::class);
    }

    public function skills(): HasManyThrough
    {
        return $this->hasManyThrough(
            Skill::class,
            SubCategory::class,
            'category_id',
            'sub_category_id',
            'id',
            'id'
        );
    }

    public function experts(): BelongsToMany
    {
        return $this->belongsToMany(
            Expert::class,
            'expert_skills',
            'skill_id',
            'expert_id'
        )
            ->join('skills', 'expert_skills.skill_id', '=', 'skills.id')
            ->join('sub_categories', 'skills.sub_category_id', '=', 'sub_categories.id')
            ->where('sub_categories.category_id', $this->id)
            ->withTimestamps();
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
        return $query->orderBy('display_order');
    }
}
