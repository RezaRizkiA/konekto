<?php

namespace App\Services\Admin;

use App\Enums\ExpertStatus;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\Expert;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class DashboardService
{
    private const CACHE_KEY = 'admin.dashboard.stats.v2';

    private const LEGACY_CACHE_KEY = 'admin.dashboard.stats';

    /**
     * Get dashboard statistics.
     *
     * @return array<string, mixed>
     */
    public function getStats(?User $viewer = null): array
    {
        $stats = Cache::remember(self::CACHE_KEY, 300, function () {
            $totalB2cClients = User::role('user')->count();

            return [
                'totalB2cClients' => $totalB2cClients,
                'totalUsers' => $totalB2cClients,
                'totalExperts' => Expert::count(),
                'pendingExperts' => Expert::where('status', ExpertStatus::Pending)->count(),
                'monthlyAppointments' => $this->getMonthlyAppointments(),
                'monthlyRevenue' => $this->getMonthlyRevenue(),
            ];
        });

        if ($viewer === null || $viewer->hasRole('admin')) {
            return $stats;
        }

        return [
            'totalB2cClients' => $viewer->can('users.view') ? $stats['totalB2cClients'] : null,
            'totalUsers' => $viewer->can('users.view') ? $stats['totalUsers'] : null,
            'totalExperts' => $viewer->can('experts.view') ? $stats['totalExperts'] : null,
            'pendingExperts' => $viewer->can('experts.view') ? $stats['pendingExperts'] : null,
            'monthlyAppointments' => $viewer->can('appointments.view') ? $stats['monthlyAppointments'] : null,
            'monthlyRevenue' => $viewer->can('transactions.view') ? $stats['monthlyRevenue'] : null,
        ];
    }

    /**
     * Get total appointments this month.
     */
    private function getMonthlyAppointments(): int
    {
        return Appointment::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();
    }

    /**
     * Get total revenue this month.
     */
    private function getMonthlyRevenue(): float
    {
        return (float) Transaction::where('payment_status', PaymentStatus::Paid)
            ->whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->sum('amount');
    }

    /**
     * Clear dashboard cache.
     */
    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget(self::LEGACY_CACHE_KEY);
    }
}
