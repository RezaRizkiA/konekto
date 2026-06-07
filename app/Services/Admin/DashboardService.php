<?php

namespace App\Services\Admin;

use App\Enums\ClientStatus;
use App\Enums\ExpertStatus;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Expert;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class DashboardService
{
    /**
     * Get dashboard statistics.
     *
     * @return array<string, mixed>
     */
    public function getStats(): array
    {
        return Cache::remember('admin.dashboard.stats', 300, function () {
            return [
                'totalUsers' => User::count(),
                'totalClients' => Client::count(),
                'totalExperts' => Expert::count(),
                'pendingClients' => Client::where('status', ClientStatus::Pending)->count(),
                'pendingExperts' => Expert::where('status', ExpertStatus::Pending)->count(),
                'monthlyAppointments' => $this->getMonthlyAppointments(),
                'monthlyRevenue' => $this->getMonthlyRevenue(),
            ];
        });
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
        Cache::forget('admin.dashboard.stats');
    }
}
