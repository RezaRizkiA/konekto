<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\MeetingPlatform;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Appointment extends Model
{
    use HasFactory;

    public function bookingCode(): string
    {
        return 'BK-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    protected $fillable = [
        'user_id',
        'expert_id',
        'skill_id',
        'consultation_package_id',
        'package_snapshot',
        'type',
        'title',
        'description',
        'appointment_date',
        'start_time',
        'end_time',
        'duration_minutes',
        'status',
        'payment_expires_at',
        'expert_payment_notified_at',
        'expert_h24_notified_at',
        'expert_h1_notified_at',
        'user_h15_notified_at',
        'meeting_opened_notified_at',
        'support_escalated_at',
        'post_session_checked_at',
        'expert_responded_at',
        'expert_rejection_reason',
        'notes',
        'meeting_link',
        'google_calendar_event_id',
        'meeting_platform',
        'price',
        'currency',
        'cancelled_by_user_id',
        'cancellation_reason',
        'cancelled_at',
        'completed_at',
        'pre_consultation_answers',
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
            'payment_expires_at' => 'datetime',
            'expert_payment_notified_at' => 'datetime',
            'expert_h24_notified_at' => 'datetime',
            'expert_h1_notified_at' => 'datetime',
            'user_h15_notified_at' => 'datetime',
            'meeting_opened_notified_at' => 'datetime',
            'support_escalated_at' => 'datetime',
            'post_session_checked_at' => 'datetime',
            'status' => AppointmentStatus::class,
            'type' => AppointmentType::class,
            'meeting_platform' => MeetingPlatform::class,
            'package_snapshot' => 'array',
            'pre_consultation_answers' => 'array',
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
        return $this->belongsTo(ConsultationPackage::class)->withTrashed();
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by_user_id');
    }

    public function transaction(): HasOne
    {
        return $this->hasOne(Transaction::class)->latestOfMany();
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(AppointmentMessage::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function supportCases(): HasMany
    {
        return $this->hasMany(AppointmentSupportCase::class);
    }

    public function latestSupportCase(): HasOne
    {
        return $this->hasOne(AppointmentSupportCase::class)->latestOfMany();
    }

    public function refundRequests(): HasMany
    {
        return $this->hasMany(AppointmentRefundRequest::class);
    }

    public function rescheduleRequests(): HasMany
    {
        return $this->hasMany(AppointmentRescheduleRequest::class);
    }

    public function preparation(): HasOne
    {
        return $this->hasOne(AppointmentPreparation::class);
    }

    public function preparationDocuments(): HasMany
    {
        return $this->hasMany(AppointmentPreparationDocument::class);
    }

    public function outcome(): HasOne
    {
        return $this->hasOne(AppointmentOutcome::class);
    }

    public function sessionArtifact(): HasOne
    {
        return $this->hasOne(AppointmentSessionArtifact::class);
    }

    public function auditEvents(): HasMany
    {
        return $this->hasMany(AppointmentAuditEvent::class)->orderBy('occurred_at');
    }

    public function deliverables(): HasMany
    {
        return $this->hasMany(AppointmentDeliverable::class);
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
