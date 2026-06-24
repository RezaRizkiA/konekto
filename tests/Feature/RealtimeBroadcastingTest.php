<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Models\Appointment;
use App\Models\Expert;
use App\Models\User;
use App\Support\AppointmentRealtimePayload;
use App\Support\BroadcastChannelAuthorization;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class RealtimeBroadcastingTest extends TestCase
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
    public function appointment_private_channel_allows_owner_and_blocks_unrelated_user(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('user');
        $otherUser = User::factory()->create();
        $otherUser->assignRole('user');
        $appointment = $this->createAppointment($owner);

        $this->assertTrue(BroadcastChannelAuthorization::canAccessAppointmentChannel($owner, $appointment->id));
        $this->assertFalse(BroadcastChannelAuthorization::canAccessAppointmentChannel($otherUser, $appointment->id));
    }

    #[Test]
    public function user_private_channel_only_allows_same_user_or_admin(): void
    {
        $user = User::factory()->create();
        $user->assignRole('user');
        $otherUser = User::factory()->create();
        $otherUser->assignRole('user');

        $this->assertTrue(BroadcastChannelAuthorization::canAccessUserChannel($user, $user->id));
        $this->assertFalse(BroadcastChannelAuthorization::canAccessUserChannel($otherUser, $user->id));
    }

    #[Test]
    public function realtime_payload_uses_the_canonical_booking_code(): void
    {
        $user = User::factory()->create();
        $appointment = $this->createAppointment($user);

        $this->assertSame(
            $appointment->bookingCode(),
            AppointmentRealtimePayload::appointment($appointment)['code'],
        );
        $this->assertSame(
            'BK-'.str_pad((string) $appointment->id, 4, '0', STR_PAD_LEFT),
            $appointment->bookingCode(),
        );
    }

    private function createAppointment(User $user): Appointment
    {
        $expert = Expert::factory()->approved()->create();

        return Appointment::query()->create([
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Standard Consultation',
            'appointment_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_minutes' => 60,
            'status' => AppointmentStatus::PendingExpert,
            'price' => 500000,
            'currency' => 'IDR',
        ]);
    }
}
