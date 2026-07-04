<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Services\Admin\DashboardService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class AdminDashboardStatsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('scout.driver', 'null');
        Cache::flush();
        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
    }

    #[Test]
    public function dashboard_stats_count_b2c_clients_from_user_role_only(): void
    {
        User::factory()->count(3)->create()->each->assignRole('user');
        User::factory()->create()->assignRole('admin');
        User::factory()->create()->assignRole('expert');
        User::factory()->create()->assignRole('operations_admin');

        $stats = app(DashboardService::class)->getStats();

        $this->assertSame(3, $stats['totalB2cClients']);
        $this->assertSame(3, $stats['totalUsers']);
    }

    #[Test]
    public function dashboard_stats_ignore_legacy_cache_payloads(): void
    {
        Cache::put('admin.dashboard.stats', [
            'totalUsers' => 99,
        ], 300);

        User::factory()->count(2)->create()->each->assignRole('user');

        $stats = app(DashboardService::class)->getStats();

        $this->assertSame(2, $stats['totalB2cClients']);
        $this->assertSame(2, $stats['totalUsers']);
    }

    #[Test]
    public function operations_admin_dashboard_stats_are_permission_filtered(): void
    {
        User::factory()->count(2)->create()->each->assignRole('user');
        $operationsAdmin = User::factory()->create();
        $operationsAdmin->assignRole('operations_admin');

        $stats = app(DashboardService::class)->getStats($operationsAdmin);

        $this->assertNull($stats['totalB2cClients']);
        $this->assertNull($stats['totalUsers']);
        $this->assertNotNull($stats['totalExperts']);
        $this->assertNotNull($stats['pendingExperts']);
        $this->assertNotNull($stats['monthlyAppointments']);
        $this->assertNotNull($stats['monthlyRevenue']);
    }
}
