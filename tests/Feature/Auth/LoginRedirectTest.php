<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\ExpertStatus;
use App\Enums\UserStatus;
use App\Models\Expert;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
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
        Config::set('scout.driver', 'null');
    }

    #[Test]
    public function regular_user_login_from_landing_page_redirects_to_experts_catalog(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'email' => 'user@example.com',
            'password' => bcrypt('Password123!'),
        ]);
        $user->assignRole('user');

        $response = $this->post(route('login.store'), [
            'email' => 'user@example.com',
            'password' => 'Password123!',
            'redirect_to' => '/',
        ]);

        $response->assertRedirect(route('experts.index'));
        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function inactive_suspended_or_banned_b2c_users_cannot_login(): void
    {
        foreach ([UserStatus::Inactive, UserStatus::Suspended, UserStatus::Banned] as $status) {
            /** @var User $user */
            $user = User::factory()->create([
                'email' => "{$status->value}@example.com",
                'password' => bcrypt('Password123!'),
                'status' => $status,
            ]);
            $user->assignRole('user');

            $this->post(route('login.store'), [
                'email' => "{$status->value}@example.com",
                'password' => 'Password123!',
                'redirect_to' => '/',
            ])
                ->assertRedirect()
                ->assertSessionHasErrors('email');

            $this->assertGuest();
        }
    }

    #[Test]
    public function admin_status_does_not_block_superadmin_login(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'email' => 'inactive-admin@example.com',
            'password' => bcrypt('Password123!'),
            'status' => UserStatus::Inactive,
        ]);
        $user->assignRole('admin');

        $response = $this->post(route('login.store'), [
            'email' => 'inactive-admin@example.com',
            'password' => 'Password123!',
            'redirect_to' => '/',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function admin_login_from_landing_page_redirects_to_admin_dashboard(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => bcrypt('Password123!'),
        ]);
        $user->assignRole('admin');

        $response = $this->post(route('login.store'), [
            'email' => 'admin@example.com',
            'password' => 'Password123!',
            'redirect_to' => '/',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function operations_admin_login_from_landing_page_redirects_to_admin_dashboard(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'email' => 'opadmin@example.com',
            'password' => bcrypt('Password123!'),
        ]);
        $user->assignRole('operations_admin');

        $response = $this->post(route('login.store'), [
            'email' => 'opadmin@example.com',
            'password' => 'Password123!',
            'redirect_to' => '/',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function approved_expert_login_from_landing_page_redirects_to_public_profile(): void
    {
        /** @var User $user */
        $user = User::factory()->onboardingCompleted()->create([
            'email' => 'expert@example.com',
            'password' => bcrypt('Password123!'),
        ]);
        $user->assignRole('expert');

        $expert = Expert::factory()->create([
            'user_id' => $user->id,
            'slug' => 'approved-expert-slug',
            'status' => ExpertStatus::Approved,
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'expert@example.com',
            'password' => 'Password123!',
            'redirect_to' => '/',
        ]);

        $response->assertRedirect(route('experts.show', 'approved-expert-slug'));
        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function pending_expert_login_from_landing_page_redirects_to_onboarding_pending(): void
    {
        /** @var User $user */
        $user = User::factory()->onboardingCompleted()->create([
            'email' => 'expert@example.com',
            'password' => bcrypt('Password123!'),
        ]);
        $user->assignRole('expert');

        $expert = Expert::factory()->create([
            'user_id' => $user->id,
            'slug' => 'pending-expert-slug',
            'status' => ExpertStatus::Pending,
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'expert@example.com',
            'password' => 'Password123!',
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
            'password' => bcrypt('Password123!'),
        ]);
        $user->assignRole('user');

        $response = $this->post(route('login.store'), [
            'email' => 'user@example.com',
            'password' => 'Password123!',
            'redirect_to' => '/experts/some-expert-slug/available-slots',
        ]);

        $response->assertRedirect('/experts/some-expert-slug/available-slots');
        $this->assertAuthenticatedAs($user);
    }
}
