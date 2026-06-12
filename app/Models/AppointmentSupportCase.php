<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class AppointmentSupportCase extends Model
{
    use HasFactory;

    protected $fillable = [
        'appointment_id',
        'user_id',
        'expert_id',
        'type',
        'category',
        'status',
        'subject',
        'description',
        'opened_by_user_id',
        'resolved_by_user_id',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function expert(): BelongsTo
    {
        return $this->belongsTo(Expert::class);
    }

    public function openedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by_user_id');
    }

    public function refundRequests(): HasMany
    {
        return $this->hasMany(AppointmentRefundRequest::class, 'support_case_id');
    }

    public function rescheduleRequests(): HasMany
    {
        return $this->hasMany(AppointmentRescheduleRequest::class, 'support_case_id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(AppointmentSupportCaseNote::class, 'appointment_support_case_id');
    }
}
