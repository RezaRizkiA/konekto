<?php

declare(strict_types=1);

namespace Tests\Feature\Booking;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\AppointmentRefundRequest;
use App\Models\AppointmentRescheduleRequest;
use App\Models\AppointmentSupportCase;
use App\Models\Expert;
use App\Models\Notification;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class AppointmentWorkflowTest extends TestCase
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
    public function expert_can_approve_own_paid_pending_appointment(): void
    {
        [$appointment, $user, $expert] = $this->createPaidAppointment();
        $expert->user->assignRole('expert');

        $this
            ->actingAs($expert->user)
            ->post(route('expert.appointments.approve', $appointment))
            ->assertRedirect();

        $appointment->refresh();

        $this->assertSame(AppointmentStatus::Confirmed, $appointment->status);
        $this->assertNotNull($appointment->expert_responded_at);
        $this->assertNotNull($appointment->meeting_link);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $user->id,
            'type' => 'appointment_confirmed',
        ]);
    }

    #[Test]
    public function expert_cannot_approve_unpaid_or_other_experts_appointment(): void
    {
        [$appointment, , $expert] = $this->createPaidAppointment(paymentStatus: PaymentStatus::Pending);
        $expert->user->assignRole('expert');

        $this
            ->actingAs($expert->user)
            ->post(route('expert.appointments.approve', $appointment))
            ->assertUnprocessable();

        [$otherAppointment] = $this->createPaidAppointment();

        $this
            ->actingAs($expert->user)
            ->post(route('expert.appointments.approve', $otherAppointment))
            ->assertForbidden();
    }

    #[Test]
    public function expert_rejects_appointment_and_opens_support_case(): void
    {
        [$appointment, $user, $expert] = $this->createPaidAppointment();
        $expert->user->assignRole('expert');

        $this
            ->actingAs($expert->user)
            ->post(route('expert.appointments.reject', $appointment), [
                'reason' => 'Saya ada jadwal mendadak dan tidak bisa mengambil sesi ini.',
            ])
            ->assertRedirect();

        $appointment->refresh();

        $this->assertSame(AppointmentStatus::Rejected, $appointment->status);
        $this->assertSame(1, AppointmentSupportCase::query()->where('type', 'expert_rejected')->count());
        $this->assertDatabaseHas('notifications', [
            'user_id' => $user->id,
            'type' => 'appointment_rejected',
        ]);
    }

    #[Test]
    public function booking_owner_can_create_support_refund_and_reschedule_requests(): void
    {
        [$appointment, $user] = $this->createPaidAppointment();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.support-cases.store', $appointment), [
                'type' => 'manual_support',
                'category' => 'meeting_access',
                'description' => 'Saya butuh bantuan untuk memastikan jadwal sesi.',
            ])
            ->assertCreated();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.reschedule-requests.store', $appointment), [
                'reason' => 'Saya perlu mengubah jadwal karena ada konflik jadwal internal.',
            ])
            ->assertCreated();

        $appointment->forceFill([
            'support_escalated_at' => now(),
        ])->save();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.refund-requests.store', $appointment), [
                'reason' => 'Saya ingin refund karena jadwal ini sudah bermasalah.',
            ])
            ->assertCreated();

        $this->assertSame(1, AppointmentRescheduleRequest::query()->count());
        $this->assertSame(1, AppointmentRefundRequest::query()->count());
        $this->assertDatabaseHas('appointment_support_cases', [
            'appointment_id' => $appointment->id,
            'type' => 'manual_support',
            'category' => 'meeting_access',
        ]);
        $this->assertGreaterThanOrEqual(2, AppointmentSupportCase::query()->count());
    }

    #[Test]
    public function manual_support_case_requires_context_description(): void
    {
        [$appointment, $user] = $this->createPaidAppointment();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.support-cases.store', $appointment), [
                'type' => 'manual_support',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category', 'description']);
    }

    #[Test]
    public function booking_show_exposes_support_category_label(): void
    {
        [$appointment, $user] = $this->createPaidAppointment();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.support-cases.store', $appointment), [
                'type' => 'manual_support',
                'category' => 'technical_issue',
                'description' => 'Audio saya bermasalah saat mencoba membuka sesi.',
            ])
            ->assertCreated();

        $this
            ->actingAs($user)
            ->get(route('bookings.show', $appointment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('booking.supportCase.category', 'technical_issue')
                ->where('booking.supportCase.categoryLabel', 'Kendala teknis')
            );
    }

    #[Test]
    public function duplicate_active_reschedule_and_refund_requests_are_blocked(): void
    {
        [$appointment, $user] = $this->createPaidAppointment();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.reschedule-requests.store', $appointment), [
                'reason' => 'Saya perlu mengubah jadwal karena ada konflik jadwal internal.',
            ])
            ->assertCreated();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.reschedule-requests.store', $appointment), [
                'reason' => 'Saya ingin mengirim request reschedule kedua untuk jadwal ini.',
            ])
            ->assertUnprocessable()
            ->assertSee('Request reschedule aktif sedang diproses.');

        $appointment->forceFill([
            'support_escalated_at' => now(),
        ])->save();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.refund-requests.store', $appointment), [
                'reason' => 'Saya ingin refund karena jadwal ini sudah bermasalah.',
            ])
            ->assertCreated();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.refund-requests.store', $appointment), [
                'reason' => 'Saya ingin mengirim refund request kedua untuk booking ini.',
            ])
            ->assertUnprocessable()
            ->assertSee('Refund request aktif sedang diproses.');
    }

    #[Test]
    public function booking_show_exposes_action_reasons_and_workflow_status_labels(): void
    {
        [$appointment, $user] = $this->createPaidAppointment();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.reschedule-requests.store', $appointment), [
                'reason' => 'Saya perlu mengubah jadwal karena ada konflik jadwal internal.',
            ])
            ->assertCreated();

        $this
            ->actingAs($user)
            ->get(route('bookings.show', $appointment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('booking.availableActions.1.key', 'request_reschedule')
                ->where('booking.availableActions.1.available', false)
                ->where('booking.availableActions.1.disabledReason', 'Request reschedule aktif sedang diproses.')
                ->where('booking.rescheduleRequests.0.statusLabel', 'Menunggu persetujuan expert')
            );
    }

    #[Test]
    public function ended_confirmed_session_becomes_completed(): void
    {
        [$appointment] = $this->createPaidAppointment(
            status: AppointmentStatus::Confirmed,
            appointmentDate: now()->subDay()->toDateString(),
            startTime: '10:00',
            endTime: '11:00',
            meetingLink: 'https://meet.test/session',
        );

        $this->artisan('bookings:process-session-lifecycle')->assertSuccessful();

        $appointment->refresh();

        $this->assertSame(AppointmentStatus::Completed, $appointment->status);
        $this->assertNotNull($appointment->completed_at);
        $this->assertSame(2, Notification::query()->where('type', 'appointment_completed')->count());
    }

    /**
     * @return array{0: Appointment, 1: User, 2: Expert}
     */
    private function createPaidAppointment(
        AppointmentStatus $status = AppointmentStatus::PendingExpert,
        PaymentStatus $paymentStatus = PaymentStatus::Paid,
        ?string $appointmentDate = null,
        string $startTime = '10:00',
        string $endTime = '11:00',
        ?string $meetingLink = null,
    ): array {
        $user = User::factory()->create();
        $user->assignRole('user');
        $expert = Expert::factory()->approved()->create();

        $appointment = Appointment::query()->create([
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Standard Consultation',
            'appointment_date' => $appointmentDate ?? now()->addDays(3)->toDateString(),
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
            'payment_status' => $paymentStatus,
        ]);

        return [$appointment, $user, $expert];
    }
}
