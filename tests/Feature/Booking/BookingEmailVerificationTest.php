<?php

namespace Tests\Feature\Booking;

use App\Models\Expert;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class BookingEmailVerificationTest extends TestCase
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
    public function guests_are_redirected_to_login_before_booking(): void
    {
        $expert = Expert::factory()->approved()->create([
            'slug' => 'product-strategy',
        ]);

        $response = $this->post(route('experts.bookings.store', $expert));

        $response->assertRedirect(route('login', absolute: false));
    }

    #[Test]
    public function unverified_users_are_redirected_to_email_verification_before_booking(): void
    {
        $expert = Expert::factory()->approved()->create([
            'slug' => 'product-strategy',
        ]);

        /** @var User $user */
        $user = User::factory()->unverified()->create();
        $user->assignRole('user');

        $response = $this
            ->actingAs($user)
            ->post(route('experts.bookings.store', $expert));

        $response->assertRedirect(route('verification.notice', absolute: false));
    }

    #[Test]
    public function verified_users_reach_booking_validation(): void
    {
        $expert = Expert::factory()->approved()->create([
            'slug' => 'product-strategy',
        ]);

        /** @var User $user */
        $user = User::factory()->create();
        $user->assignRole('user');

        $response = $this
            ->actingAs($user)
            ->post(route('experts.bookings.store', $expert));

        $response
            ->assertRedirect()
            ->assertSessionHasErrors('consultation_package_id');
    }
}
