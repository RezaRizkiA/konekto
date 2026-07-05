<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserStatus;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Skill;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

final class GetAdminManagementDataAction
{
    /**
     * @return array<string, mixed>
     */
    public function users(array $filters, ?string $role = null): array
    {
        $query = User::query()
            ->select(['id', 'name', 'username', 'email', 'phone', 'status', 'email_verified_at', 'created_at'])
            ->with('roles:id,name')
            ->latest('created_at');

        if ($role !== null) {
            $query->role($role);
        }

        $this->applyUserFilters($query, $filters);

        return [
            'users' => $query->paginate(15)->withQueryString()->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'phone' => $user->phone,
                'status' => $user->status?->value ?? (string) $user->status,
                'roles' => $user->roles->pluck('name')->values(),
                'emailVerifiedAt' => $user->email_verified_at?->format('d M Y H:i'),
                'createdAt' => $user->created_at?->format('d M Y'),
            ]),
            'filters' => [
                'search' => $filters['search'] ?? null,
                'role' => $role,
            ],
            'statusOptions' => array_map(fn (UserStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ], UserStatus::cases()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function clients(array $filters): array
    {
        $query = Client::query()
            ->select(['id', 'user_id', 'name', 'slug', 'type', 'status', 'website', 'require_internal_approval', 'created_at'])
            ->with('owner:id,name,email')
            ->withCount(['employees', 'appointments'])
            ->latest('created_at');

        if (($filters['search'] ?? null) !== null) {
            $search = trim((string) $filters['search']);
            $query->where(fn (Builder $builder) => $builder
                ->where('name', 'like', "%{$search}%")
                ->orWhereHas('owner', fn (Builder $owner) => $owner
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")));
        }

        if (($filters['status'] ?? null) !== null) {
            $query->where('status', $filters['status']);
        }

        return [
            'clients' => $query->paginate(15)->withQueryString()->through(fn (Client $client): array => [
                'id' => $client->id,
                'name' => $client->name,
                'slug' => $client->slug,
                'type' => $client->type?->value ?? (string) $client->type,
                'status' => $client->status?->value ?? (string) $client->status,
                'website' => $client->website,
                'ownerName' => $client->owner?->name,
                'ownerEmail' => $client->owner?->email,
                'employeesCount' => $client->employees_count,
                'appointmentsCount' => $client->appointments_count,
                'requiresApproval' => (bool) $client->require_internal_approval,
                'createdAt' => $client->created_at?->format('d M Y'),
            ]),
            'filters' => [
                'search' => $filters['search'] ?? null,
                'status' => $filters['status'] ?? null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function skills(array $filters): array
    {
        $query = Skill::query()
            ->select(['id', 'sub_category_id', 'name', 'slug', 'description', 'is_active', 'created_at'])
            ->with('subCategory:id,category_id,name')
            ->withCount(['experts', 'appointments'])
            ->orderBy('name');

        if (($filters['search'] ?? null) !== null) {
            $search = trim((string) $filters['search']);
            $query->where(fn (Builder $builder) => $builder
                ->where('name', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%"));
        }

        if (($filters['status'] ?? null) === 'active') {
            $query->where('is_active', true);
        }

        if (($filters['status'] ?? null) === 'inactive') {
            $query->where('is_active', false);
        }

        return [
            'skills' => $query->paginate(15)->withQueryString()->through(fn (Skill $skill): array => [
                'id' => $skill->id,
                'name' => $skill->name,
                'slug' => $skill->slug,
                'description' => $skill->description,
                'subCategoryName' => $skill->subCategory?->name,
                'isActive' => (bool) $skill->is_active,
                'expertsCount' => $skill->experts_count,
                'appointmentsCount' => $skill->appointments_count,
                'createdAt' => $skill->created_at?->format('d M Y'),
            ]),
            'filters' => [
                'search' => $filters['search'] ?? null,
                'status' => $filters['status'] ?? null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function appointments(array $filters): array
    {
        $query = $this->appointmentBaseQuery()
            ->with('transaction:transactions.id,transactions.appointment_id,transactions.payment_status,transactions.amount')
            ->latest('created_at');

        $this->applyAppointmentFilters($query, $filters);

        return [
            'appointments' => $query->paginate(15)->withQueryString()->through(fn (Appointment $appointment): array => $this->appointmentRow($appointment)),
            'filters' => $this->normalizedAppointmentFilters($filters),
            'statusOptions' => array_map(fn (AppointmentStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ], AppointmentStatus::cases()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function transactions(array $filters): array
    {
        $query = Transaction::query()
            ->select([
                'id',
                'appointment_id',
                'user_id',
                'expert_id',
                'amount',
                'platform_fee_amount',
                'expert_earning',
                'currency',
                'payment_method',
                'payment_status',
                'payment_gateway',
                'paid_at',
                'created_at',
            ])
            ->with([
                'user:id,name,email',
                'expert:id,user_id',
                'expert.user:id,name,email',
                'appointment:id,title,appointment_date,start_time,status',
            ])
            ->latest('created_at');

        if (($filters['status'] ?? null) !== null) {
            $query->where('payment_status', $filters['status']);
        }

        if (($filters['from'] ?? null) !== null) {
            $query->whereDate('created_at', '>=', CarbonImmutable::parse((string) $filters['from'])->toDateString());
        }

        if (($filters['to'] ?? null) !== null) {
            $query->whereDate('created_at', '<=', CarbonImmutable::parse((string) $filters['to'])->toDateString());
        }

        if (($filters['search'] ?? null) !== null) {
            $search = trim((string) $filters['search']);
            $query->where(fn (Builder $builder) => $builder
                ->where('id', (int) $search)
                ->orWhereHas('user', fn (Builder $user) => $user
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")));
        }

        return [
            'transactions' => $query->paginate(15)->withQueryString()->through(fn (Transaction $transaction): array => [
                'id' => $transaction->id,
                'appointmentId' => $transaction->appointment_id,
                'appointmentTitle' => $transaction->appointment?->title,
                'userName' => $transaction->user?->name,
                'expertName' => $transaction->expert?->user?->name,
                'amount' => (float) $transaction->amount,
                'platformFeeAmount' => (float) $transaction->platform_fee_amount,
                'expertEarning' => (float) $transaction->expert_earning,
                'currency' => $transaction->currency,
                'paymentMethod' => $transaction->payment_method?->value,
                'paymentStatus' => $transaction->payment_status?->value,
                'paymentGateway' => $transaction->payment_gateway,
                'paidAt' => $transaction->paid_at?->format('d M Y H:i'),
                'createdAt' => $transaction->created_at?->format('d M Y H:i'),
            ]),
            'filters' => [
                'search' => $filters['search'] ?? null,
                'status' => $filters['status'] ?? null,
                'from' => $filters['from'] ?? null,
                'to' => $filters['to'] ?? null,
            ],
            'statusOptions' => array_map(fn (PaymentStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ], PaymentStatus::cases()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function consultationReport(array $filters): array
    {
        $query = $this->appointmentBaseQuery()
            ->with('transaction:transactions.id,transactions.appointment_id,transactions.payment_status,transactions.amount,transactions.platform_fee_amount,transactions.expert_earning')
            ->orderByDesc('appointment_date')
            ->orderByDesc('start_time');

        $this->applyAppointmentFilters($query, $filters);

        $allRows = (clone $query)->limit(500)->get();
        $paidRows = $allRows->filter(fn (Appointment $appointment): bool => $appointment->transaction?->payment_status === PaymentStatus::Paid);

        return [
            'appointments' => $query->paginate(20)->withQueryString()->through(fn (Appointment $appointment): array => $this->appointmentRow($appointment)),
            'summary' => [
                'totalConsultations' => $allRows->count(),
                'completedConsultations' => $allRows->where('status', AppointmentStatus::Completed)->count(),
                'paidTransactions' => $paidRows->count(),
                'grossRevenue' => (float) $paidRows->sum(fn (Appointment $appointment): float => (float) $appointment->transaction?->amount),
            ],
            'filters' => $this->normalizedAppointmentFilters($filters),
            'statusOptions' => array_map(fn (AppointmentStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ], AppointmentStatus::cases()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function roleAccess(?string $selectedRoleName = null): array
    {
        $excludedRoles = ['client_owner', 'employee'];

        /** @var \Illuminate\Database\Eloquent\Collection<int, Role> $roles */
        $roles = Role::query()
            ->where('guard_name', 'web')
            ->whereNotIn('name', $excludedRoles)
            ->orderBy('name')
            ->get();

        $selectedRoleName ??= $roles->first()?->name;

        /** @var Role|null $currentRole */
        $currentRole = $roles->firstWhere('name', $selectedRoleName);

        $allPermissions = Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get();

        return [
            'roles' => $roles->map(fn (Role $role): array => [
                'name' => $role->name,
                'permissionCount' => $role->permissions()->count(),
            ])->values()->all(),
            'selectedRole' => $currentRole !== null ? [
                'name' => $currentRole->name,
                'permissions' => $currentRole->permissions()->pluck('name')->sort()->values()->all(),
            ] : null,
            'permissionGroups' => $allPermissions
                ->groupBy(fn (Permission $permission): string => str($permission->name)->before('.')->headline()->toString())
                ->map(fn (Collection $permissions): array => $permissions
                    ->map(fn (Permission $permission): array => [
                        'name' => $permission->name,
                        'label' => str($permission->name)->after('.')->headline()->toString(),
                    ])
                    ->values()
                    ->all())
                ->all(),
        ];
    }

    /**
     * @return Collection<int, Permission>
     */
    public function delegableOperationsAdminPermissions(): Collection
    {
        $allowedNames = [
            'experts.view',
            'experts.verify',
            'appointments.view',
            'appointments.update',
            'transactions.view',
            'transactions.refund',
            'reports.view',
            'reports.print',
        ];

        return Permission::query()
            ->select(['id', 'name', 'guard_name'])
            ->where('guard_name', 'web')
            ->whereIn('name', $allowedNames)
            ->orderBy('name')
            ->get();
    }

    private function applyUserFilters(Builder $query, array $filters): void
    {
        if (($filters['search'] ?? null) === null) {
            return;
        }

        $search = trim((string) $filters['search']);
        $query->where(fn (Builder $builder) => $builder
            ->where('name', 'like', "%{$search}%")
            ->orWhere('email', 'like', "%{$search}%")
            ->orWhere('username', 'like', "%{$search}%"));
    }

    private function appointmentBaseQuery(): Builder
    {
        return Appointment::query()
            ->select([
                'id',
                'user_id',
                'expert_id',
                'skill_id',
                'title',
                'appointment_date',
                'start_time',
                'end_time',
                'duration_minutes',
                'status',
                'price',
                'currency',
                'created_at',
            ])
            ->with([
                'user:id,name,email',
                'expert:id,user_id',
                'expert.user:id,name,email',
                'skill:id,name',
            ]);
    }

    private function applyAppointmentFilters(Builder $query, array $filters): void
    {
        if (($filters['status'] ?? null) !== null) {
            $query->where('status', $filters['status']);
        }

        if (($filters['from'] ?? null) !== null) {
            $query->whereDate('appointment_date', '>=', CarbonImmutable::parse((string) $filters['from'])->toDateString());
        }

        if (($filters['to'] ?? null) !== null) {
            $query->whereDate('appointment_date', '<=', CarbonImmutable::parse((string) $filters['to'])->toDateString());
        }

        if (($filters['search'] ?? null) !== null) {
            $search = trim((string) $filters['search']);
            $query->where(fn (Builder $builder) => $builder
                ->where('title', 'like', "%{$search}%")
                ->orWhereHas('user', fn (Builder $user) => $user
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"))
                ->orWhereHas('expert.user', fn (Builder $expertUser) => $expertUser
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")));
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function appointmentRow(Appointment $appointment): array
    {
        return [
            'id' => $appointment->id,
            'bookingCode' => $appointment->bookingCode(),
            'title' => $appointment->title,
            'userName' => $appointment->user?->name,
            'userEmail' => $appointment->user?->email,
            'expertName' => $appointment->expert?->user?->name,
            'skillName' => $appointment->skill?->name,
            'appointmentDate' => $appointment->appointment_date?->format('d M Y'),
            'startTime' => $appointment->start_time,
            'endTime' => $appointment->end_time,
            'durationMinutes' => $appointment->duration_minutes,
            'status' => $appointment->status?->value,
            'statusLabel' => $appointment->status?->label(),
            'price' => (float) $appointment->price,
            'currency' => $appointment->currency,
            'paymentStatus' => $appointment->transaction?->payment_status?->value,
            'transactionAmount' => $appointment->transaction?->amount !== null ? (float) $appointment->transaction->amount : null,
            'createdAt' => $appointment->created_at?->format('d M Y H:i'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizedAppointmentFilters(array $filters): array
    {
        return [
            'search' => $filters['search'] ?? null,
            'status' => $filters['status'] ?? null,
            'from' => $filters['from'] ?? null,
            'to' => $filters['to'] ?? null,
        ];
    }
}
