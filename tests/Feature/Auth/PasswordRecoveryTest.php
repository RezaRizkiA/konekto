<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class PasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function password_recovery_pages_render_the_expected_components(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/ForgotPassword'));

        $this->get(route('password.reset', [
            'token' => 'test-token',
            'email' => 'user@example.com',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/ResetPassword')
                ->where('email', 'user@example.com')
                ->where('token', 'test-token')
            );
    }

    #[Test]
    public function a_user_can_request_a_password_reset_link(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'user@example.com']);

        $this->post(route('password.email'), [
            'email' => ' USER@EXAMPLE.COM ',
        ])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    #[Test]
    public function a_user_can_reset_their_password(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewSecurePass123!',
            'password_confirmation' => 'NewSecurePass123!',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewSecurePass123!', $user->fresh()->password));
    }

    #[Test]
    public function an_authenticated_user_can_confirm_their_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('CurrentPass123!'),
        ]);

        $this->actingAs($user)
            ->post(route('password.confirm'), [
                'password' => 'CurrentPass123!',
            ])
            ->assertRedirect(route('dashboard'));
    }

    #[Test]
    public function an_unverified_user_can_request_another_verification_link(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertSessionHas('status', 'verification-link-sent');

        Notification::assertSentTo($user, VerifyEmail::class);
    }
}
