<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpertBankAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'expert_id',
        'bank_name',
        'account_number',
        'account_holder_name',
        'branch',
        'is_verified',
        'verification_method',
        'verification_date',
        'is_primary',
    ];

    protected $hidden = [
        'account_number',
    ];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
            'is_primary' => 'boolean',
            'verification_date' => 'datetime',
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

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    public function getMaskedAccountNumberAttribute(): string
    {
        $number = $this->account_number;
        $length = strlen($number);
        
        if ($length <= 4) {
            return $number;
        }
        
        return str_repeat('*', $length - 4) . substr($number, -4);
    }
}
