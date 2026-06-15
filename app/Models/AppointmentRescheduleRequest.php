<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AppointmentRescheduleRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'appointment_id',
        'support_case_id',
        'requested_by_user_id',
        'requested_by_role',
        'old_appointment_date',
        'old_start_time',
        'old_end_time',
        'requested_appointment_date',
        'requested_start_time',
        'requested_end_time',
        'reason',
        'status',
        'waiting_on',
        'expires_at',
        'expired_at',
        'decided_by_user_id',
        'decision_note',
        'system_reason',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'old_appointment_date' => 'date',
            'requested_appointment_date' => 'date',
            'expires_at' => 'datetime',
            'expired_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function supportCase(): BelongsTo
    {
        return $this->belongsTo(AppointmentSupportCase::class, 'support_case_id');
    }
}
