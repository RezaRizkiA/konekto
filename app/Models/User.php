<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'phone',
        'avatar',
        'gender',
        'address',
        'calendar_connected',
        'timezone',
        'locale',
        'status',
        'onboarding_completed',
        'interests',
        'suspended_at',
        'suspension_reason',
        'banned_at',
        'banned_reason',
        'last_login_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'calendar_connected' => 'boolean',
            'onboarding_completed' => 'boolean',
            'interests' => 'array',
            'inactive_at' => 'datetime',
            'suspended_at' => 'datetime',
            'banned_at' => 'datetime',
            'last_login_at' => 'datetime',
            'status' => UserStatus::class,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function ownedClient(): HasOne
    {
        return $this->hasOne(Client::class, 'user_id');
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function expert(): HasOne
    {
        return $this->hasOne(Expert::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function oauthCredentials(): HasMany
    {
        return $this->hasMany(UserOAuthCredential::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function appointmentParticipations(): HasMany
    {
        return $this->hasMany(AppointmentParticipant::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function employeeInvitations(): HasMany
    {
        return $this->hasMany(EmployeeInvitation::class);
    }

    public function adminAuditEvents(): HasMany
    {
        return $this->hasMany(AdminUserAuditEvent::class, 'target_user_id');
    }

    public function performedAdminAuditEvents(): HasMany
    {
        return $this->hasMany(AdminUserAuditEvent::class, 'actor_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors & Helpers
    |--------------------------------------------------------------------------
    */

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    public function isSuspended(): bool
    {
        return $this->status === UserStatus::Suspended;
    }

    public function isBanned(): bool
    {
        return $this->status === UserStatus::Banned;
    }

    protected function avatarUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (! $this->avatar) {
                    return null;
                }

                // If already a full URL, return as is
                if (Str::startsWith($this->avatar, ['http://', 'https://'])) {
                    return $this->avatar;
                }

                $path = ltrim($this->avatar, '/');

                if (config('filesystems.default') === 's3') {
                    return Storage::disk('s3')->url($path);
                }

                if (Str::startsWith($path, 'storage/')) {
                    return "/{$path}";
                }

                return "/storage/{$path}";
            }
        );
    }
}
