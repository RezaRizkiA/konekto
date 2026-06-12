<?php

declare(strict_types=1);

namespace Tests\Feature\Booking;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\Expert;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class AppointmentMessageTest extends TestCase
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
    public function paid_booking_owner_can_send_and_read_appointment_messages(): void
    {
        $user = User::factory()->create();
        $user->assignRole('user');
        $appointment = $this->createAppointment($user, PaymentStatus::Paid);

        $sendResponse = $this
            ->actingAs($user)
            ->postJson(route('bookings.messages.store', $appointment), [
                'body' => 'Halo, saya ingin konfirmasi sesi besok.',
            ]);

        $sendResponse
            ->assertCreated()
            ->assertJsonPath('message.body', 'Halo, saya ingin konfirmasi sesi besok.')
            ->assertJsonPath('message.isMine', true);

        $readResponse = $this
            ->actingAs($user)
            ->getJson(route('bookings.messages.index', $appointment));

        $readResponse
            ->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.body', 'Halo, saya ingin konfirmasi sesi besok.');
    }

    #[Test]
    public function unpaid_booking_cannot_use_appointment_chat(): void
    {
        $user = User::factory()->create();
        $user->assignRole('user');
        $appointment = $this->createAppointment($user, PaymentStatus::Pending);

        $response = $this
            ->actingAs($user)
            ->postJson(route('bookings.messages.store', $appointment), [
                'body' => 'Apakah chat sudah aktif?',
            ]);

        $response->assertForbidden();
    }

    #[Test]
    public function completed_paid_booking_can_read_messages_but_cannot_send_new_messages(): void
    {
        $user = User::factory()->create();
        $user->assignRole('user');
        $appointment = $this->createAppointment($user, PaymentStatus::Paid, AppointmentStatus::Completed);

        $appointment->messages()->create([
            'user_id' => $user->id,
            'body' => 'Riwayat chat sebelum sesi selesai.',
        ]);

        $this
            ->actingAs($user)
            ->getJson(route('bookings.messages.index', $appointment))
            ->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.body', 'Riwayat chat sebelum sesi selesai.');

        $this
            ->actingAs($user)
            ->postJson(route('bookings.messages.store', $appointment), [
                'body' => 'Pesan setelah selesai.',
            ])
            ->assertForbidden();
    }

    #[Test]
    public function non_owner_cannot_read_appointment_chat(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('user');
        $otherUser = User::factory()->create();
        $otherUser->assignRole('user');
        $appointment = $this->createAppointment($owner, PaymentStatus::Paid);

        $response = $this
            ->actingAs($otherUser)
            ->getJson(route('bookings.messages.index', $appointment));

        $response->assertForbidden();
    }

    private function createAppointment(
        User $user,
        PaymentStatus $paymentStatus,
        AppointmentStatus $appointmentStatus = AppointmentStatus::PendingExpert,
    ): Appointment
    {
        $expert = Expert::factory()->approved()->create();

        $appointment = Appointment::query()->create([
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Standard Consultation',
            'appointment_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_minutes' => 60,
            'status' => $appointmentStatus,
            'price' => 500000,
            'currency' => 'IDR',
        ]);

        Transaction::query()->create([
            'appointment_id' => $appointment->id,
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'amount' => 504440,
            'platform_fee_percentage' => 0,
            'platform_fee_amount' => 0,
            'payment_gateway_fee' => 4440,
            'expert_earning' => 500000,
            'currency' => 'IDR',
            'payment_status' => $paymentStatus,
        ]);

        return $appointment;
    }
}
