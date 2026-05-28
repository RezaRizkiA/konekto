<?php

namespace App\Models;

use App\Enums\PayoutStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payout extends Model
{
    use HasFactory;

    protected $fillable = [
        'expert_id',
        'bank_account_id',
        'transaction_ids',
        'total_transactions',
        'gross_amount',
        'platform_fee_amount',
        'payment_gateway_fee',
        'net_amount',
        'payout_method',
        'payout_status',
        'payout_gateway',
        'payout_gateway_ref',
        'payout_receipt_url',
        'admin_note',
        'processed_by_user_id',
        'scheduled_at',
        'processed_at',
        'failed_reason',
    ];

    protected $hidden = [
        'payout_gateway_ref',
    ];

    protected function casts(): array
    {
        return [
            'transaction_ids' => 'array',
            'gross_amount' => 'decimal:2',
            'platform_fee_amount' => 'decimal:2',
            'payment_gateway_fee' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'scheduled_at' => 'datetime',
            'processed_at' => 'datetime',
            'payout_status' => PayoutStatus::class,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function expert(): BelongsTo
    {
        return $this->belongsTo(Expert::class);
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(ExpertBankAccount::class, 'bank_account_id');
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by_user_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopePending($query)
    {
        return $query->where('payout_status', PayoutStatus::Pending);
    }

    public function scopeCompleted($query)
    {
        return $query->where('payout_status', PayoutStatus::Completed);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function isCompleted(): bool
    {
        return $this->payout_status === PayoutStatus::Completed;
    }

    public function isPending(): bool
    {
        return $this->payout_status === PayoutStatus::Pending;
    }
}
