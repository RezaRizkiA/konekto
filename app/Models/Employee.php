<?php

namespace App\Models;

use App\Enums\EmployeeStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'client_id',
        'position',
        'team_id',
        'is_owner',
        'status',
        'can_manage_company',
        'can_make_appointment',
        'can_invite_employees',
        'can_approve_appointments',
        'can_view_team_appointments',
        'appointment_budget_limit',
        'termination_reason',
        'terminated_at',
        'joined_at',
    ];

    protected function casts(): array
    {
        return [
            'is_owner' => 'boolean',
            'can_manage_company' => 'boolean',
            'can_make_appointment' => 'boolean',
            'can_invite_employees' => 'boolean',
            'can_approve_appointments' => 'boolean',
            'can_view_team_appointments' => 'boolean',
            'appointment_budget_limit' => 'decimal:2',
            'terminated_at' => 'datetime',
            'joined_at' => 'datetime',
            'status' => EmployeeStatus::class,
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

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function budgetUsages(): HasMany
    {
        return $this->hasMany(EmployeeBudgetUsage::class);
    }

    public function appointmentParticipations(): HasMany
    {
        return $this->hasMany(AppointmentParticipant::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeActive($query)
    {
        return $query->where('status', EmployeeStatus::Active);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function isActive(): bool
    {
        return $this->status === EmployeeStatus::Active;
    }

    public function canMakeAppointment(): bool
    {
        return $this->can_make_appointment && $this->isActive();
    }
}
