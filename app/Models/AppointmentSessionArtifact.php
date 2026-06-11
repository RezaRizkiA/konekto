<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AppointmentSessionArtifact extends Model
{
    use HasFactory;

    protected $fillable = [
        'appointment_id',
        'expert_notes',
        'recording_url',
        'transcript_url',
        'ai_notes_status',
    ];

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function hasRecording(): bool
    {
        return filled($this->recording_url);
    }

    public function hasTranscript(): bool
    {
        return filled($this->transcript_url);
    }

    public function hasExpertNotes(): bool
    {
        return filled($this->expert_notes);
    }
}
