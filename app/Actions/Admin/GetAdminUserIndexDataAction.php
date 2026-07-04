<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Enums\UserStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final class GetAdminUserIndexDataAction
{
    /**
     * @param  array{
     *     search: string|null,
     *     status: string|null,
     *     email_verified: string|null,
     *     deleted: string,
     *     registered_from: string|null,
     *     registered_to: string|null
     * }  $filters
     * @return array<string, mixed>
     */
    public function handle(array $filters): array
    {
        $query = User::query()
            ->select([
                'id',
                'name',
                'username',
                'email',
                'phone',
                'status',
                'email_verified_at',
                'created_at',
                'deleted_at',
            ])
            ->with('roles:id,name')
            ->latest('created_at');

        $this->applyDeletedFilter($query, $filters['deleted']);
        $query->role('user');
        $this->applyFilters($query, $filters);

        $summaryQuery = clone $query;

        return [
            'users' => $query->paginate(15)->withQueryString()->through(fn (User $user): array => $this->row($user)),
            'filters' => $filters,
            'summary' => $this->summary($summaryQuery),
            'statusOptions' => array_map(fn (UserStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ], UserStatus::cases()),
            'deletedOptions' => [
                ['value' => 'without', 'label' => 'Aktif saja'],
                ['value' => 'with', 'label' => 'Termasuk terhapus'],
                ['value' => 'only', 'label' => 'Terhapus saja'],
            ],
            'emailVerifiedOptions' => [
                ['value' => 'verified', 'label' => 'Terverifikasi'],
                ['value' => 'unverified', 'label' => 'Belum verifikasi'],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        if (($filters['search'] ?? null) !== null) {
            $search = trim((string) $filters['search']);
            $query->where(fn (Builder $builder) => $builder
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%"));
        }

        if (($filters['status'] ?? null) !== null) {
            $query->where('status', $filters['status']);
        }

        if (($filters['email_verified'] ?? null) === 'verified') {
            $query->whereNotNull('email_verified_at');
        }

        if (($filters['email_verified'] ?? null) === 'unverified') {
            $query->whereNull('email_verified_at');
        }

        if (($filters['registered_from'] ?? null) !== null) {
            $query->whereDate('created_at', '>=', CarbonImmutable::parse((string) $filters['registered_from'])->toDateString());
        }

        if (($filters['registered_to'] ?? null) !== null) {
            $query->whereDate('created_at', '<=', CarbonImmutable::parse((string) $filters['registered_to'])->toDateString());
        }
    }

    private function applyDeletedFilter(Builder $query, string $deleted): void
    {
        if ($deleted === 'with') {
            $query->withTrashed();
        }

        if ($deleted === 'only') {
            $query->onlyTrashed();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function row(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $user->phone,
            'status' => $user->status?->value ?? (string) $user->status,
            'roles' => $user->roles->pluck('name')->values(),
            'emailVerifiedAt' => $user->email_verified_at?->format('d M Y H:i'),
            'createdAt' => $user->created_at?->format('d M Y'),
            'deletedAt' => $user->deleted_at?->format('d M Y H:i'),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function summary(Builder $query): array
    {
        return [
            'total' => (clone $query)->count(),
            'verified' => (clone $query)->whereNotNull('email_verified_at')->count(),
            'unverified' => (clone $query)->whereNull('email_verified_at')->count(),
            'suspended' => (clone $query)->where('status', UserStatus::Suspended->value)->count(),
            'banned' => (clone $query)->where('status', UserStatus::Banned->value)->count(),
            'deleted' => (clone $query)->onlyTrashed()->count(),
        ];
    }
}
