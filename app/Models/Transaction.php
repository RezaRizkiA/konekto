<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'appointment_id',
        'user_id',
        'client_id',
        'expert_id',
        'amount',
        'platform_fee_percentage',
        'platform_fee_amount',
        'payment_gateway_fee',
        'expert_earning',
        'currency',
        'payment_method',
        'payment_status',
        'deducted_from_balance',
        'payment_gateway',
        'payment_gateway_ref',
        'payment_gateway_order_id',
        'paid_at',
        'expires_at',
        'payment_url',
        'payout_status',
        'payout_id',
        'payout_scheduled_at',
        'payout_completed_at',
        'refund_amount',
        'refund_reason',
        'refunded_at',
        'metadata',
    ];

    protected $hidden = [
        'payment_gateway_ref',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'platform_fee_percentage' => 'decimal:2',
            'platform_fee_amount' => 'decimal:2',
            'payment_gateway_fee' => 'decimal:2',
            'expert_earning' => 'decimal:2',
            'refund_amount' => 'decimal:2',
            'deducted_from_balance' => 'boolean',
            'paid_at' => 'datetime',
            'expires_at' => 'datetime',
            'payout_scheduled_at' => 'datetime',
            'payout_completed_at' => 'datetime',
            'refunded_at' => 'datetime',
            'metadata' => 'array',
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'payout_status' => PayoutStatus::class,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function expert(): BelongsTo
    {
        return $this->belongsTo(Expert::class);
    }

    public function payout(): BelongsTo
    {
        return $this->belongsTo(Payout::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopePaid($query)
    {
        return $query->where('payment_status', PaymentStatus::Paid);
    }

    public function scopePending($query)
    {
        return $query->where('payment_status', PaymentStatus::Pending);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function isPaid(): bool
    {
        return $this->payment_status === PaymentStatus::Paid;
    }

    public function isPending(): bool
    {
        return $this->payment_status === PaymentStatus::Pending;
    }

    public function isRefunded(): bool
    {
        return $this->payment_status === PaymentStatus::Refunded;
    }
}
