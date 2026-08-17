<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class UserRegistrationVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
    }

    #[Test]
    public function user_registration_redirects_to_email_verification_and_keeps_intended_expert_page(): void
    {
        Notification::fake();

        $response = $this->post(route('register.store'), [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'SecurePass123!',
            'redirect_to' => '/expert/product-strategy',
        ]);

        $response
            ->assertRedirect(route('verification.notice', absolute: false))
            ->assertSessionHas('url.intended', '/expert/product-strategy');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'jane@example.com',
            'email_verified_at' => null,
        ]);

        $this->assertTrue(User::where('email', 'jane@example.com')->firstOrFail()->hasRole('user'));
    }

    #[Test]
    public function verified_user_is_redirected_to_the_intended_expert_page(): void
    {
        /** @var User $user */
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->id,
                'hash' => sha1($user->email),
            ],
        );

        $response = $this
            ->actingAs($user)
            ->withSession(['url.intended' => '/expert/product-strategy'])
            ->get($verificationUrl);

        $response->assertRedirect('/expert/product-strategy');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    #[Test]
    public function unverified_expert_accessing_verification_notice_is_redirected_to_expert_verify_email(): void
    {
        /** @var User $expertUser */
        $expertUser = User::factory()->unverified()->create();
        $expertUser->assignRole('expert');

        $response = $this->actingAs($expertUser)
            ->get(route('verification.notice'));

        $response->assertRedirect(route('expert.onboarding.verify_email'));
    }

    #[Test]
    public function verified_expert_accessing_verification_notice_is_redirected_to_expert_onboarding(): void
    {
        /** @var User $expertUser */
        $expertUser = User::factory()->create(['email_verified_at' => now()]);
        $expertUser->assignRole('expert');

        $response = $this->actingAs($expertUser)
            ->get(route('verification.notice'));

        $response->assertRedirect(route('expert.onboarding'));
    }

    #[Test]
    public function unverified_user_accessing_verification_notice_renders_verify_email_page(): void
    {
        /** @var User $user */
        $user = User::factory()->unverified()->create();
        $user->assignRole('user');

        $response = $this->actingAs($user)
            ->get(route('verification.notice'));

        $response->assertOk();
    }
}
