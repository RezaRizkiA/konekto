<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Expert;
use App\Models\ExpertAvailability;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class ExpertAvailabilityTest extends TestCase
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
    public function an_authenticated_approved_expert_can_view_their_availability_index(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['email_verified_at' => now(), 'onboarding_completed' => true]);
        $user->assignRole('expert');

        $expert = Expert::factory()->approved()->create(['user_id' => $user->id]);

        // Pre-create some availabilities
        ExpertAvailability::create([
            'expert_id'    => $expert->id,
            'day_of_week'  => 1, // Senin
            'is_available' => true,
            'start_time'   => '08:00',
            'end_time'     => '16:00',
        ]);

        $response = $this->actingAs($user)
            ->get(route('expert.availability.index'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Experts/Availability/Index')
            ->has('availability', 7)
            ->where('availability.1.day_name', 'Senin')
            ->where('availability.1.is_available', true)
            ->where('availability.1.start_time', '08:00')
            ->where('availability.1.end_time', '16:00')
        );
    }

    #[Test]
    public function an_expert_can_update_their_availability_schedule(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['email_verified_at' => now(), 'onboarding_completed' => true]);
        $user->assignRole('expert');

        $expert = Expert::factory()->approved()->create(['user_id' => $user->id]);

        // Generate full 7 days payload
        $payload = [];
        for ($i = 0; $i < 7; $i++) {
            $payload[] = [
                'day_of_week'  => $i,
                'is_available' => $i === 1 || $i === 3, // Senin & Rabu
                'start_time'   => '09:00',
                'end_time'     => '17:00',
            ];
        }

        $response = $this->actingAs($user)
            ->put(route('expert.availability.update'), [
                'availability' => $payload,
            ]);

        $response->assertRedirect(route('expert.availability.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('expert_availability', [
            'expert_id'    => $expert->id,
            'day_of_week'  => 1,
            'is_available' => true,
            'start_time'   => '09:00',
            'end_time'     => '17:00',
        ]);

        $this->assertDatabaseHas('expert_availability', [
            'expert_id'    => $expert->id,
            'day_of_week'  => 3,
            'is_available' => true,
            'start_time'   => '09:00',
            'end_time'     => '17:00',
        ]);

        $this->assertDatabaseHas('expert_availability', [
            'expert_id'    => $expert->id,
            'day_of_week'  => 0, // Minggu (unavailable)
            'is_available' => false,
            'start_time'   => null,
            'end_time'     => null,
        ]);
    }

    #[Test]
    public function update_availability_validates_input_correctly(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['email_verified_at' => now(), 'onboarding_completed' => true]);
        $user->assignRole('expert');

        $expert = Expert::factory()->approved()->create(['user_id' => $user->id]);

        // 1. Invalid size (not 7 days)
        $response = $this->actingAs($user)
            ->put(route('expert.availability.update'), [
                'availability' => [
                    ['day_of_week' => 1, 'is_available' => true, 'start_time' => '09:00', 'end_time' => '17:00'],
                ],
            ]);
        $response->assertSessionHasErrors('availability');

        // 2. End time before start time
        $payload = [];
        for ($i = 0; $i < 7; $i++) {
            $payload[] = [
                'day_of_week'  => $i,
                'is_available' => true,
                'start_time'   => '17:00',
                'end_time'     => '09:00', // End time before start time!
            ];
        }

        $response2 = $this->actingAs($user)
            ->put(route('expert.availability.update'), [
                'availability' => $payload,
            ]);
        $response2->assertSessionHasErrors('availability.*.end_time');
    }

    #[Test]
    public function guests_cannot_access_expert_availability(): void
    {
        $response = $this->get(route('expert.availability.index'));
        $response->assertRedirect(route('login'));

        $response2 = $this->put(route('expert.availability.update'), [
            'availability' => [],
        ]);
        $response2->assertRedirect(route('login'));
    }
}
