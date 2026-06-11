<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AppointmentOutcome extends Model
{
    use HasFactory;

    protected $fillable = [
        'appointment_id',
        'summary',
        'recommendations',
        'action_items',
        'follow_up_notes',
        'published_by_user_id',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'action_items' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by_user_id');
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }
}
