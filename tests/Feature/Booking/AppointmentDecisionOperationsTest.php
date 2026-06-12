<?php

declare(strict_types=1);

namespace Tests\Feature\Booking;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\AppointmentRefundRequest;
use App\Models\AppointmentRescheduleRequest;
use App\Models\Expert;
use App\Models\Transaction;
use App\Models\User;
use App\Support\AppointmentAuditLogger;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class AppointmentDecisionOperationsTest extends TestCase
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
    public function expert_can_approve_user_reschedule_request_and_apply_new_schedule(): void
    {
        [$appointment, $user, $expert] = $this->createPaidAppointment(status: AppointmentStatus::Confirmed);
        $expert->user->assignRole('expert');

        $this
            ->actingAs($user)
            ->postJson(route('bookings.reschedule-requests.store', $appointment), [
                'requested_appointment_date' => now()->addDays(3)->toDateString(),
                'requested_start_time' => '13:00',
                'requested_end_time' => '14:00',
                'reason' => 'Saya perlu mengubah jadwal karena ada konflik meeting internal.',
            ])
            ->assertCreated();

        $rescheduleRequest = AppointmentRescheduleRequest::query()->firstOrFail();

        $this
            ->actingAs($expert->user)
            ->post(route('expert.reschedule-requests.approve', $rescheduleRequest), [
                'note' => 'Slot baru tersedia.',
            ])
            ->assertRedirect();

        $appointment->refresh();
        $rescheduleRequest->refresh();

        $this->assertSame('approved', $rescheduleRequest->status);
        $this->assertNull($rescheduleRequest->waiting_on);
        $this->assertSame(now()->addDays(3)->toDateString(), $appointment->appointment_date->toDateString());
        $this->assertSame('13:00', $appointment->start_time);
        $this->assertSame('14:00', $appointment->end_time);
        $this->assertDatabaseHas('appointment_audit_events', [
            'appointment_id' => $appointment->id,
            'event_type' => AppointmentAuditLogger::RESCHEDULE_APPLIED,
            'actor_role' => 'expert',
        ]);
    }

    #[Test]
    public function expert_can_propose_reschedule_and_user_can_accept_it(): void
    {
        [$appointment, $user, $expert] = $this->createPaidAppointment(status: AppointmentStatus::Confirmed);
        $expert->user->assignRole('expert');

        $this
            ->actingAs($expert->user)
            ->postJson(route('expert.appointments.reschedule-proposals.store', $appointment), [
                'requested_appointment_date' => now()->addDays(5)->toDateString(),
                'requested_start_time' => '15:00',
                'requested_end_time' => '16:00',
                'reason' => 'Expert perlu menggeser sesi karena agenda konsultasi sebelumnya diperpanjang.',
            ])
            ->assertCreated();

        $rescheduleRequest = AppointmentRescheduleRequest::query()->firstOrFail();

        $this->assertSame('expert', $rescheduleRequest->requested_by_role);
        $this->assertSame('pending_user', $rescheduleRequest->status);
        $this->assertSame('user', $rescheduleRequest->waiting_on);

        $this
            ->actingAs($user)
            ->postJson(route('bookings.reschedule-requests.approve', $rescheduleRequest))
            ->assertOk();

        $appointment->refresh();
        $rescheduleRequest->refresh();

        $this->assertSame('approved', $rescheduleRequest->status);
        $this->assertSame(now()->addDays(5)->toDateString(), $appointment->appointment_date->toDateString());
        $this->assertSame('15:00', $appointment->start_time);
        $this->assertDatabaseHas('appointment_audit_events', [
            'appointment_id' => $appointment->id,
            'event_type' => AppointmentAuditLogger::RESCHEDULE_REQUESTED,
            'actor_role' => 'expert',
        ]);
    }

    #[Test]
    public function admin_can_approve_refund_request_for_gateway_processing(): void
    {
        [$appointment, $user] = $this->createPaidAppointment();
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this
            ->actingAs($user)
            ->postJson(route('bookings.refund-requests.store', $appointment), [
                'reason' => 'Saya ingin refund karena booking belum mendapatkan konfirmasi expert.',
            ])
            ->assertCreated();

        $refundRequest = AppointmentRefundRequest::query()->firstOrFail();

        $this
            ->actingAs($admin)
            ->post(route('admin.refund-requests.approve', $refundRequest), [
                'note' => 'Eligible sesuai policy.',
            ])
            ->assertRedirect();

        $refundRequest->refresh();
        $transaction = $appointment->transaction()->firstOrFail();

        $this->assertSame('processing_gateway', $refundRequest->status);
        $this->assertNull($refundRequest->waiting_on);
        $this->assertSame('504440.00', (string) $transaction->refund_amount);
        $this->assertSame($refundRequest->reason, $transaction->refund_reason);
        $this->assertDatabaseHas('appointment_audit_events', [
            'appointment_id' => $appointment->id,
            'event_type' => AppointmentAuditLogger::REFUND_APPROVED,
            'actor_role' => 'admin',
        ]);
    }

    #[Test]
    public function admin_support_queue_lists_active_decision_work(): void
    {
        [$appointment, $user] = $this->createPaidAppointment(status: AppointmentStatus::Confirmed);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this
            ->actingAs($user)
            ->postJson(route('bookings.reschedule-requests.store', $appointment), [
                'requested_appointment_date' => now()->addDays(4)->toDateString(),
                'requested_start_time' => '09:00',
                'requested_end_time' => '10:00',
                'reason' => 'Saya perlu reschedule karena jadwal internal berubah mendadak.',
            ])
            ->assertCreated();

        $this
            ->actingAs($admin)
            ->withHeader('X-Inertia', 'true')
            ->withHeader('X-Inertia-Version', $this->inertiaAssetVersion())
            ->get(route('admin.support-queue.index'))
            ->assertOk()
            ->assertJsonPath('component', 'Admin/SupportQueue/Index')
            ->assertJsonPath('props.rescheduleRequests.0.appointmentId', $appointment->id)
            ->assertJsonPath('props.rescheduleRequests.0.waitingOnLabel', 'Menunggu expert')
            ->assertJsonPath('props.supportCases.0.appointmentId', $appointment->id);
    }

    /**
     * @return array{0: Appointment, 1: User, 2: Expert}
     */
    private function createPaidAppointment(
        AppointmentStatus $status = AppointmentStatus::PendingExpert,
        ?string $appointmentDate = null,
    ): array {
        $user = User::factory()->create();
        $user->assignRole('user');
        $expert = Expert::factory()->approved()->create();

        $appointment = Appointment::query()->create([
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Standard Consultation',
            'appointment_date' => $appointmentDate ?? now()->addDay()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_minutes' => 60,
            'status' => $status,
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

        return [$appointment, $user, $expert];
    }

    private function inertiaAssetVersion(): string
    {
        $manifest = public_path('build/manifest.json');

        return file_exists($manifest) ? hash_file('xxh128', $manifest) : '';
    }
}
