<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AppointmentRefundRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'appointment_id',
        'transaction_id',
        'support_case_id',
        'requested_by_user_id',
        'amount',
        'reason',
        'status',
        'waiting_on',
        'decided_by_user_id',
        'decision_note',
        'refund_key',
        'gateway_refund_id',
        'gateway_status',
        'gateway_response',
        'gateway_error',
        'gateway_processed_at',
        'bank_confirmed_at',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'gateway_response' => 'array',
            'gateway_processed_at' => 'datetime',
            'bank_confirmed_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function supportCase(): BelongsTo
    {
        return $this->belongsTo(AppointmentSupportCase::class, 'support_case_id');
    }
}
