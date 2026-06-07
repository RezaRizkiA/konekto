<?php

declare(strict_types=1);

namespace Tests\Feature\Booking;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\PaymentStatus;
use App\Events\AppointmentEscalated;
use App\Events\AppointmentReminderTriggered;
use App\Models\Appointment;
use App\Models\Expert;
use App\Models\Notification;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class SessionLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
        Config::set('scout.driver', 'null');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    #[Test]
    public function lifecycle_command_sends_confirmed_session_h15_and_h5_once(): void
    {
        Event::fake([
            AppointmentReminderTriggered::class,
        ]);
        Carbon::setTestNow('2026-06-07 09:46:00');

        $appointment = $this->createAppointment(
            status: AppointmentStatus::Confirmed,
            appointmentDate: '2026-06-07',
            startTime: '10:00',
            endTime: '11:00',
            meetingLink: 'https://meet.test/session',
        );

        $this->artisan('bookings:process-session-lifecycle')->assertSuccessful();
        $this->artisan('bookings:process-session-lifecycle')->assertSuccessful();

        $appointment->refresh();

        $this->assertNotNull($appointment->user_h15_notified_at);
        $this->assertNull($appointment->meeting_opened_notified_at);
        $this->assertSame(1, Notification::query()->where('type', 'appointment_h15_reminder')->count());

        Event::assertDispatched(AppointmentReminderTriggered::class, fn (AppointmentReminderTriggered $event): bool => $event->milestone === 'user_h15');

        Carbon::setTestNow('2026-06-07 09:56:00');

        $this->artisan('bookings:process-session-lifecycle')->assertSuccessful();
        $this->artisan('bookings:process-session-lifecycle')->assertSuccessful();

        $appointment->refresh();

        $this->assertNotNull($appointment->meeting_opened_notified_at);
        $this->assertSame(1, Notification::query()->where('type', 'meeting_opened')->count());
    }

    #[Test]
    public function lifecycle_command_sends_pending_expert_h1_and_overdue_escalation_once(): void
    {
        Event::fake([
            AppointmentReminderTriggered::class,
            AppointmentEscalated::class,
        ]);
        Carbon::setTestNow('2026-06-07 09:30:00');

        $appointment = $this->createAppointment(
            status: AppointmentStatus::PendingExpert,
            appointmentDate: '2026-06-07',
            startTime: '10:00',
            endTime: '11:00',
        );

        $this->artisan('bookings:process-session-lifecycle')->assertSuccessful();
        $this->artisan('bookings:process-session-lifecycle')->assertSuccessful();

        $appointment->refresh();

        $this->assertNotNull($appointment->expert_h1_notified_at);
        $this->assertNull($appointment->support_escalated_at);
        $this->assertSame(1, Notification::query()->where('type', 'expert_confirmation_h1')->count());
        $this->assertSame(1, Notification::query()->where('type', 'expert_confirmation_delayed')->count());

        Carbon::setTestNow('2026-06-07 10:01:00');

        $this->artisan('bookings:process-session-lifecycle')->assertSuccessful();
        $this->artisan('bookings:process-session-lifecycle')->assertSuccessful();

        $appointment->refresh();

        $this->assertNotNull($appointment->support_escalated_at);
        $this->assertSame(1, Notification::query()->where('type', 'appointment_support_escalated')->count());

        Event::assertDispatched(AppointmentEscalated::class);
    }

    private function createAppointment(
        AppointmentStatus $status,
        string $appointmentDate,
        string $startTime,
        string $endTime,
        ?string $meetingLink = null,
    ): Appointment {
        $user = User::factory()->create();
        $user->assignRole('user');
        $expert = Expert::factory()->approved()->create();

        $appointment = Appointment::query()->create([
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Standard Consultation',
            'appointment_date' => $appointmentDate,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'duration_minutes' => 60,
            'status' => $status,
            'meeting_link' => $meetingLink,
            'meeting_platform' => $meetingLink ? 'google_meet' : null,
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
            'payment_status' => PaymentStatus::Paid,
        ]);

        return $appointment;
    }
}
