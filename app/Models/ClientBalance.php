<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientBalance extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'balance',
        'total_topped_up',
        'total_spent',
        'currency',
        'last_topup_at',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
            'total_topped_up' => 'decimal:2',
            'total_spent' => 'decimal:2',
            'last_topup_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function hasEnoughBalance(float $amount): bool
    {
        return $this->balance >= $amount;
    }

    public function deduct(float $amount): void
    {
        $this->balance -= $amount;
        $this->total_spent += $amount;
        $this->save();
    }

    public function topup(float $amount): void
    {
        $this->balance += $amount;
        $this->total_topped_up += $amount;
        $this->last_topup_at = now();
        $this->save();
    }
}
