<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeBudgetUsage extends Model
{
    use HasFactory;

    protected $table = 'employee_budget_usage';

    protected $fillable = [
        'employee_id',
        'period_month',
        'period_year',
        'budget_limit',
        'used_amount',
        'remaining_amount',
        'total_appointments',
    ];

    protected function casts(): array
    {
        return [
            'budget_limit' => 'decimal:2',
            'used_amount' => 'decimal:2',
            'remaining_amount' => 'decimal:2',
            'total_appointments' => 'integer',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function hasEnoughBudget(float $amount): bool
    {
        return $this->remaining_amount >= $amount;
    }

    public function use(float $amount): void
    {
        $this->used_amount += $amount;
        $this->remaining_amount -= $amount;
        $this->total_appointments++;
        $this->save();
    }
}
