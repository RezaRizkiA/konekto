<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Expert;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class DashboardRedirectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
        Config::set('scout.driver', 'null');
    }

    #[Test]
    public function guest_is_redirected_to_login(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    #[Test]
    #[DataProvider('standardRoleRedirectProvider')]
    public function standard_roles_are_redirected_to_their_dashboard(
        string $role,
        string $expectedRoute,
    ): void {
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route($expectedRoute));
    }

    /**
     * @return array<string, array{role: string, expectedRoute: string}>
     */
    public static function standardRoleRedirectProvider(): array
    {
        return [
            'admin' => [
                'role' => 'admin',
                'expectedRoute' => 'admin.dashboard',
            ],
            'operations admin' => [
                'role' => 'operations_admin',
                'expectedRoute' => 'admin.dashboard',
            ],
            'user' => [
                'role' => 'user',
                'expectedRoute' => 'user.dashboard',
            ],
        ];
    }

    #[Test]
    public function approved_expert_is_redirected_to_expert_dashboard(): void
    {
        $expert = Expert::factory()->approved()->create();
        $expert->user->assignRole('expert');

        $this->actingAs($expert->user)
            ->get(route('dashboard'))
            ->assertRedirect(route('expert.dashboard'));
    }

    #[Test]
    #[DataProvider('onboardingExpertStateProvider')]
    public function pending_or_rejected_expert_is_redirected_to_onboarding(
        string $factoryState,
    ): void {
        $expert = Expert::factory()->{$factoryState}()->create();
        $expert->user->assignRole('expert');

        $this->actingAs($expert->user)
            ->get(route('dashboard'))
            ->assertRedirect(route('expert.onboarding.pending'));
    }

    /**
     * @return array<string, array{factoryState: string}>
     */
    public static function onboardingExpertStateProvider(): array
    {
        return [
            'pending' => ['factoryState' => 'pending'],
            'rejected' => ['factoryState' => 'rejected'],
        ];
    }

    #[Test]
    #[DataProvider('fallbackRoleProvider')]
    public function roles_without_a_dashboard_are_redirected_to_welcome(string $role): void
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('welcome'));
    }

    /**
     * @return array<string, array{role: string}>
     */
    public static function fallbackRoleProvider(): array
    {
        return [
            'client owner' => ['role' => 'client_owner'],
            'unsupported employee' => ['role' => 'employee'],
        ];
    }
}
