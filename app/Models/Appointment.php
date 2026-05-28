<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\ApprovalStatus;
use App\Enums\MeetingPlatform;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Appointment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'expert_id',
        'skill_id',
        'consultation_package_id',
        'type',
        'title',
        'description',
        'appointment_date',
        'start_time',
        'end_time',
        'duration_minutes',
        'status',
        'expert_approve_status',
        'expert_responded_at',
        'expert_rejection_reason',
        'notes',
        'meeting_link',
        'meeting_platform',
        'price',
        'currency',
        'cancelled_by_user_id',
        'cancellation_reason',
        'cancelled_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'appointment_date' => 'date',
            'duration_minutes' => 'integer',
            'price' => 'decimal:2',
            'expert_responded_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'completed_at' => 'datetime',
            'status' => AppointmentStatus::class,
            'type' => AppointmentType::class,
            'expert_approve_status' => ApprovalStatus::class,
            'meeting_platform' => MeetingPlatform::class,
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

    public function expert(): BelongsTo
    {
        return $this->belongsTo(Expert::class);
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    public function consultationPackage(): BelongsTo
    {
        return $this->belongsTo(ConsultationPackage::class);
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by_user_id');
    }

    public function transaction(): HasOne
    {
        return $this->hasOne(Transaction::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeStatus($query, AppointmentStatus|string $status)
    {
        $value = $status instanceof AppointmentStatus ? $status->value : $status;

        return $query->where('status', $value);
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', AppointmentStatus::Confirmed);
    }

    public function scopeUpcoming($query)
    {
        return $query
            ->where('appointment_date', '>=', now()->toDateString())
            ->whereIn('status', [
                AppointmentStatus::PendingPayment,
                AppointmentStatus::PendingExpert,
                AppointmentStatus::Confirmed,
                AppointmentStatus::InProgress,
            ]);
    }

    public function scopeForExpert($query, Expert|int $expert)
    {
        $expertId = $expert instanceof Expert ? $expert->id : $expert;

        return $query->where('expert_id', $expertId);
    }

    public function scopeForUser($query, User|int $user)
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where('user_id', $userId);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function isPendingPayment(): bool
    {
        return $this->status === AppointmentStatus::PendingPayment;
    }

    public function isPendingExpert(): bool
    {
        return $this->status === AppointmentStatus::PendingExpert;
    }

    public function isPending(): bool
    {
        return in_array($this->status, [
            AppointmentStatus::PendingPayment,
            AppointmentStatus::PendingExpert,
        ], true);
    }

    public function isConfirmed(): bool
    {
        return $this->status === AppointmentStatus::Confirmed;
    }

    public function isInProgress(): bool
    {
        return $this->status === AppointmentStatus::InProgress;
    }

    public function isCompleted(): bool
    {
        return $this->status === AppointmentStatus::Completed;
    }

    public function isCancelled(): bool
    {
        return $this->status === AppointmentStatus::Cancelled;
    }

    public function isRejected(): bool
    {
        return $this->status === AppointmentStatus::Rejected;
    }

    public function isExpired(): bool
    {
        return $this->status === AppointmentStatus::Expired;
    }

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
}
