<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\SocialAccount;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class GoogleAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
    }

    #[Test]
    public function google_redirect_keeps_only_a_safe_destination(): void
    {
        Socialite::fake('google');

        $response = $this->get(route('auth.google.redirect', [
            'redirect_to' => '/\\evil.example/path',
        ]));

        $response->assertRedirect();
        $response->assertSessionHas('oauth.google.redirect_to', '/experts');
    }

    #[Test]
    public function a_new_user_can_register_and_sign_in_with_google(): void
    {
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-123',
            'name' => 'Jane Google',
            'email' => 'JANE@EXAMPLE.COM',
            'avatar' => 'https://example.com/jane.jpg',
        ]));

        $response = $this
            ->withSession(['oauth.google.redirect_to' => '/experts/product-strategy'])
            ->get(route('auth.google.callback'));

        $response->assertRedirect('/experts/product-strategy');
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'jane@example.com')->firstOrFail();

        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertTrue($user->hasRole('user'));
        $this->assertSame('https://example.com/jane.jpg', $user->avatar);
        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider_name' => 'google',
            'provider_id' => 'google-123',
            'token' => null,
            'refresh_token' => null,
        ]);
    }

    #[Test]
    public function an_existing_google_connection_signs_in_its_user(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $user->assignRole('user');
        SocialAccount::query()->create([
            'user_id' => $user->id,
            'provider_name' => 'google',
            'provider_id' => 'google-existing',
        ]);

        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-existing',
            'email' => $user->email,
        ]));

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect('/experts');
        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function google_does_not_silently_link_an_existing_password_account(): void
    {
        User::factory()->create(['email' => 'existing@example.com']);

        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-new',
            'email' => 'existing@example.com',
        ]));

        $response = $this->get(route('auth.google.callback'));

        $response
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('oauth');

        $this->assertGuest();
        $this->assertDatabaseMissing('social_accounts', [
            'provider_name' => 'google',
            'provider_id' => 'google-new',
        ]);
    }
}
