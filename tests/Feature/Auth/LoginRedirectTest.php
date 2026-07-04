<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\Expert;
use App\Models\User;
use App\Enums\ExpertStatus;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class LoginRedirectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
        \Illuminate\Support\Facades\Config::set('scout.driver', 'null');
    }

    #[Test]
    public function regular_user_login_from_landing_page_redirects_to_experts_catalog(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'email' => 'user@example.com',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole('user');

        $response = $this->post(route('login.store'), [
            'email' => 'user@example.com',
            'password' => 'password',
            'redirect_to' => '/',
        ]);

        $response->assertRedirect(route('experts.index'));
        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function admin_login_from_landing_page_redirects_to_admin_dashboard(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole('admin');

        $response = $this->post(route('login.store'), [
            'email' => 'admin@example.com',
            'password' => 'password',
            'redirect_to' => '/',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function operations_admin_login_from_landing_page_redirects_to_operations_admin_dashboard(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'email' => 'opadmin@example.com',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole('operations_admin');

        $response = $this->post(route('login.store'), [
            'email' => 'opadmin@example.com',
            'password' => 'password',
            'redirect_to' => '/',
        ]);

        $response->assertRedirect(route('operations-admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function approved_expert_login_from_landing_page_redirects_to_public_profile(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'email' => 'expert@example.com',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole('expert');

        $expert = Expert::factory()->create([
            'user_id' => $user->id,
            'slug' => 'approved-expert-slug',
            'status' => ExpertStatus::Approved,
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'expert@example.com',
            'password' => 'password',
            'redirect_to' => '/',
        ]);

        $response->assertRedirect(route('experts.show', 'approved-expert-slug'));
        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function pending_expert_login_from_landing_page_redirects_to_onboarding_pending(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'email' => 'expert@example.com',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole('expert');

        $expert = Expert::factory()->create([
            'user_id' => $user->id,
            'slug' => 'pending-expert-slug',
            'status' => ExpertStatus::Pending,
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'expert@example.com',
            'password' => 'password',
            'redirect_to' => '/',
        ]);

        $response->assertRedirect(route('expert.onboarding.pending'));
        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function deep_link_redirect_is_preserved_regardless_of_role(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'email' => 'user@example.com',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole('user');

        $response = $this->post(route('login.store'), [
            'email' => 'user@example.com',
            'password' => 'password',
            'redirect_to' => '/experts/some-expert-slug/available-slots',
        ]);

        $response->assertRedirect('/experts/some-expert-slug/available-slots');
        $this->assertAuthenticatedAs($user);
    }
}
