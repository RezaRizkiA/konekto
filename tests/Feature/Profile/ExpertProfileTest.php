<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

use App\Models\Expert;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class ExpertProfileTest extends TestCase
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
    public function expert_can_view_expert_profile_edit_page(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['email_verified_at' => now(), 'onboarding_completed' => true]);
        $user->assignRole('expert');

        $expert = Expert::factory()->approved()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->get(route('expert.profile.edit'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Experts/Profile/Edit')
            ->where('user.id', $user->id)
            ->where('expert.profession', $expert->profession)
        );
    }

    #[Test]
    public function expert_can_update_professional_information(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['email_verified_at' => now(), 'onboarding_completed' => true]);
        $user->assignRole('expert');

        $expert = Expert::factory()->approved()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->put(route('expert.profile.update-professional'), [
            'slug' => 'senior-cloud-architect-10',
            'profession' => 'Senior Cloud Architect',
            'linkedin_url' => 'https://linkedin.com/in/testexpert',
            'portfolio_url' => 'https://github.com/testexpert',
            'years_of_experience' => 10,
            'bio' => 'Experiencing over a decade in enterprise cloud infrastructure.',
            'education' => 'S1 Teknik Informatika',
            'certifications' => ['AWS Certified Solutions Architect'],
            'languages' => ['Indonesian', 'English'],

        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('experts', [
            'id' => $expert->id,
            'profession' => 'Senior Cloud Architect',
            'years_of_experience' => 10,
        ]);
    }

    #[Test]
    public function admin_and_operations_admin_can_access_profile_edit(): void
    {
        /** @var User $admin */
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $responseAdmin = $this->actingAs($admin)->get(route('profile.edit'));
        $responseAdmin->assertOk();
        $responseAdmin->assertInertia(fn ($page) => $page->component('Admin/Profile/Edit'));

        /** @var User $opsAdmin */
        $opsAdmin = User::factory()->create();
        $opsAdmin->assignRole('operations_admin');

        $responseOps = $this->actingAs($opsAdmin)->get(route('profile.edit'));
        $responseOps->assertOk();
        $responseOps->assertInertia(fn ($page) => $page->component('Admin/Profile/Edit'));
    }

    #[Test]
    public function expert_can_check_slug_availability_and_receive_suggestions_if_taken(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['email_verified_at' => now(), 'onboarding_completed' => true]);
        $user->assignRole('expert');
        Expert::factory()->approved()->create(['user_id' => $user->id, 'slug' => 'my-own-slug']);

        // Taken by another expert
        Expert::factory()->approved()->create(['slug' => 'muhammad-rizki']);

        $responseAvailable = $this->actingAs($user)->getJson(route('expert.profile.check-slug', ['slug' => 'my-own-slug']));
        $responseAvailable->assertOk()->assertJson(['available' => true]);

        $responseTaken = $this->actingAs($user)->getJson(route('expert.profile.check-slug', ['slug' => 'muhammad-rizki']));
        $responseTaken->assertOk()->assertJson(['available' => false, 'message' => 'Already taken']);
        $this->assertNotEmpty($responseTaken->json('suggestions'));
    }
}
