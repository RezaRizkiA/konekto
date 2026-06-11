<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class AppointmentPreparation extends Model
{
    use HasFactory;

    protected $fillable = [
        'appointment_id',
        'brief',
        'goals',
        'context',
        'questions_for_expert',
        'constraints',
        'checklist',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'checklist' => 'array',
            'submitted_at' => 'datetime',
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(AppointmentPreparationDocument::class);
    }
}
