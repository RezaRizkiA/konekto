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
use App\Models\ExpertAvailability;
use App\Models\Transaction;
use App\Models\User;
use App\Support\AppointmentAuditLogger;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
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
        Config::set('services.midtrans.server_key', 'SB-Mid-server-test');
        Config::set('services.midtrans.base_url', 'https://api.sandbox.midtrans.com');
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
        $this->assertSame(2, $appointment->messages()->where('type', 'system')->count());
        $this->assertDatabaseHas('appointment_messages', [
            'appointment_id' => $appointment->id,
            'type' => 'system',
            'body' => 'Expert menyetujui perubahan jadwal konsultasi.',
        ]);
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
        $this->assertNotNull($rescheduleRequest->expires_at);
        $this->assertSame(1, $appointment->messages()->where('type', 'system')->count());

        $this
            ->actingAs($user)
            ->postJson(route('bookings.reschedule-requests.approve', $rescheduleRequest))
            ->assertOk();

        $appointment->refresh();
        $rescheduleRequest->refresh();

        $this->assertSame('approved', $rescheduleRequest->status);
        $this->assertSame(now()->addDays(5)->toDateString(), $appointment->appointment_date->toDateString());
        $this->assertSame('15:00', $appointment->start_time);
        $this->assertSame(2, $appointment->messages()->where('type', 'system')->count());
        $this->assertDatabaseHas('appointment_messages', [
            'appointment_id' => $appointment->id,
            'type' => 'system',
            'body' => 'User menyetujui perubahan jadwal konsultasi.',
        ]);
        $this->assertDatabaseHas('appointment_audit_events', [
            'appointment_id' => $appointment->id,
            'event_type' => AppointmentAuditLogger::RESCHEDULE_REQUESTED,
            'actor_role' => 'expert',
        ]);
    }

    #[Test]
    public function expert_cannot_propose_reschedule_after_h24_cutoff(): void
    {
        [$appointment, , $expert] = $this->createPaidAppointment(
            status: AppointmentStatus::PendingExpert,
            appointmentDate: now()->subDay()->toDateString(),
        );
        $expert->user->assignRole('expert');

        $this
            ->actingAs($expert->user)
            ->postJson(route('expert.appointments.reschedule-proposals.store', $appointment), [
                'requested_appointment_date' => now()->addDays(2)->toDateString(),
                'requested_start_time' => '15:00',
                'requested_end_time' => '16:00',
                'reason' => 'Expert mengajukan jadwal baru karena jadwal booking sebelumnya sudah lewat.',
            ])
            ->assertUnprocessable()
            ->assertSee('Reschedule hanya tersedia maksimal H-24 sebelum sesi.');

        $this->assertDatabaseCount('appointment_reschedule_requests', 0);
    }

    #[Test]
    public function user_reschedule_quota_is_limited_by_created_requests_per_role(): void
    {
        [$appointment, $user, $expert] = $this->createPaidAppointment(status: AppointmentStatus::Confirmed);
        $expert->user->assignRole('expert');

        foreach ([1, 2] as $offset) {
            AppointmentRescheduleRequest::query()->create([
                'appointment_id' => $appointment->id,
                'requested_by_user_id' => $user->id,
                'requested_by_role' => 'user',
                'old_appointment_date' => now()->addDays(3)->toDateString(),
                'old_start_time' => '10:00',
                'old_end_time' => '11:00',
                'requested_appointment_date' => now()->addDays(3 + $offset)->toDateString(),
                'requested_start_time' => '13:00',
                'requested_end_time' => '14:00',
                'reason' => 'Approved user reschedule history.',
                'status' => 'approved',
                'waiting_on' => null,
                'decided_at' => now(),
            ]);
        }

        $this
            ->actingAs($user)
            ->postJson(route('bookings.reschedule-requests.store', $appointment), [
                'requested_appointment_date' => now()->addDays(6)->toDateString(),
                'requested_start_time' => '14:00',
                'requested_end_time' => '15:00',
                'reason' => 'Saya perlu reschedule lagi karena ada konflik mendadak.',
            ])
            ->assertUnprocessable()
            ->assertSee('Kuota reschedule untuk pihak ini sudah habis.');

        $this
            ->actingAs($expert->user)
            ->postJson(route('expert.appointments.reschedule-proposals.store', $appointment), [
                'requested_appointment_date' => now()->addDays(6)->toDateString(),
                'requested_start_time' => '15:00',
                'requested_end_time' => '16:00',
                'reason' => 'Expert masih memiliki kuota reschedule sendiri.',
            ])
            ->assertCreated();
    }

    #[Test]
    public function expired_user_reschedule_requests_still_spend_request_quota(): void
    {
        [$appointment, $user] = $this->createPaidAppointment(status: AppointmentStatus::Confirmed);

        $this
            ->actingAs($user)
            ->postJson(route('bookings.reschedule-requests.store', $appointment), [
                'requested_appointment_date' => now()->addDays(4)->toDateString(),
                'requested_start_time' => '13:00',
                'requested_end_time' => '14:00',
                'reason' => 'Saya perlu reschedule karena jadwal internal berubah mendadak.',
            ])
            ->assertCreated();

        $rescheduleRequest = AppointmentRescheduleRequest::query()->firstOrFail();
        $rescheduleRequest->forceFill(['expires_at' => now()->subMinute()])->save();

        $this->artisan('bookings:expire-reschedule-requests')->assertSuccessful();

        $rescheduleRequest->refresh();

        $this->assertSame('expired', $rescheduleRequest->status);
        $this->assertNull($rescheduleRequest->waiting_on);
        $this->assertNotNull($rescheduleRequest->expired_at);

        $this
            ->actingAs($user)
            ->postJson(route('bookings.reschedule-requests.store', $appointment), [
                'requested_appointment_date' => now()->addDays(5)->toDateString(),
                'requested_start_time' => '14:00',
                'requested_end_time' => '15:00',
                'reason' => 'Saya memilih slot lain setelah request sebelumnya timeout.',
            ])
            ->assertCreated();

        $secondRequest = AppointmentRescheduleRequest::query()->latest()->firstOrFail();
        $secondRequest->forceFill(['expires_at' => now()->subMinute()])->save();

        $this->artisan('bookings:expire-reschedule-requests')->assertSuccessful();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.reschedule-requests.store', $appointment), [
                'requested_appointment_date' => now()->addDays(6)->toDateString(),
                'requested_start_time' => '15:00',
                'requested_end_time' => '16:00',
                'reason' => 'Saya mencoba reschedule ketiga setelah dua request sebelumnya kedaluwarsa.',
            ])
            ->assertUnprocessable()
            ->assertSee('Kuota reschedule untuk pihak ini sudah habis.');
    }

    #[Test]
    public function expert_can_decline_user_reschedule_request_with_decision_message(): void
    {
        [$appointment, $user, $expert] = $this->createPaidAppointment(status: AppointmentStatus::Confirmed);
        $expert->user->assignRole('expert');

        $this
            ->actingAs($user)
            ->postJson(route('bookings.reschedule-requests.store', $appointment), [
                'requested_appointment_date' => now()->addDays(4)->toDateString(),
                'requested_start_time' => '13:00',
                'requested_end_time' => '14:00',
                'reason' => 'Saya perlu mengubah jadwal karena ada konflik meeting internal.',
            ])
            ->assertCreated();

        $rescheduleRequest = AppointmentRescheduleRequest::query()->firstOrFail();

        $this
            ->actingAs($expert->user)
            ->post(route('expert.reschedule-requests.decline', $rescheduleRequest), [
                'note' => 'Slot tersebut tidak cocok untuk konsultasi ini.',
            ])
            ->assertRedirect();

        $rescheduleRequest->refresh();

        $this->assertSame('declined', $rescheduleRequest->status);
        $this->assertNull($rescheduleRequest->waiting_on);
        $this->assertSame('Slot tersebut tidak cocok untuk konsultasi ini.', $rescheduleRequest->decision_note);
        $this->assertSame(2, $appointment->messages()->where('type', 'system')->count());
        $this->assertDatabaseHas('appointment_messages', [
            'appointment_id' => $appointment->id,
            'type' => 'system',
            'body' => 'Expert menolak perubahan jadwal konsultasi.',
        ]);
    }

    #[Test]
    public function admin_can_approve_refund_request_for_gateway_processing(): void
    {
        [$appointment, $user] = $this->createPaidAppointment(AppointmentStatus::Rejected);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $transaction = $appointment->transaction()->firstOrFail();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.refund-requests.store', $appointment), [
                'reason' => 'Saya ingin refund karena booking belum mendapatkan konfirmasi expert.',
            ])
            ->assertCreated();

        $refundRequest = AppointmentRefundRequest::query()->firstOrFail();

        Http::fake([
            "api.sandbox.midtrans.com/v2/KONEKTO-{$transaction->id}-{$appointment->id}/refund" => Http::response([
                'status_code' => '200',
                'transaction_status' => 'refund',
                'refund_chargeback_id' => 77,
                'refund_amount' => '504440.00',
                'refund_key' => 'refund-'.$refundRequest->id,
            ]),
        ]);

        $this
            ->actingAs($admin)
            ->post(route('admin.refund-requests.approve', $refundRequest), [
                'note' => 'Eligible sesuai policy.',
            ])
            ->assertRedirect();

        $refundRequest->refresh();
        $transaction->refresh();

        $this->assertSame('processing_gateway', $refundRequest->status);
        $this->assertNull($refundRequest->waiting_on);
        $this->assertSame('refund-'.$refundRequest->id, $refundRequest->refund_key);
        $this->assertSame('77', $refundRequest->gateway_refund_id);
        $this->assertSame('504440.00', (string) $transaction->refund_amount);
        $this->assertSame($refundRequest->reason, $transaction->refund_reason);
        $this->assertDatabaseHas('appointment_audit_events', [
            'appointment_id' => $appointment->id,
            'event_type' => AppointmentAuditLogger::REFUND_APPROVED,
            'actor_role' => 'admin',
        ]);
    }

    #[Test]
    public function failed_refund_gateway_can_be_retried_with_same_refund_key(): void
    {
        [$appointment, $user] = $this->createPaidAppointment(AppointmentStatus::Rejected);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $transaction = $appointment->transaction()->firstOrFail();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.refund-requests.store', $appointment), [
                'reason' => 'Saya ingin refund karena booking belum mendapatkan konfirmasi expert.',
            ])
            ->assertCreated();

        $refundRequest = AppointmentRefundRequest::query()->firstOrFail();

        Http::fake([
            'api.sandbox.midtrans.com/v2/*/refund' => Http::sequence()
                ->push([
                    'status_code' => '412',
                    'status_message' => 'Merchant cannot modify the status of the transaction',
                ])
                ->push([
                    'status_code' => '200',
                    'transaction_status' => 'refund',
                    'refund_chargeback_id' => 88,
                    'refund_key' => 'refund-'.$refundRequest->id,
                ]),
        ]);

        $this
            ->actingAs($admin)
            ->post(route('admin.refund-requests.approve', $refundRequest), [
                'note' => 'Eligible sesuai policy.',
            ])
            ->assertRedirect();

        $refundRequest->refresh();

        $this->assertSame('failed_gateway', $refundRequest->status);
        $this->assertSame('admin', $refundRequest->waiting_on);
        $this->assertSame('refund-'.$refundRequest->id, $refundRequest->refund_key);

        $this
            ->actingAs($admin)
            ->post(route('admin.refund-requests.retry-gateway', $refundRequest))
            ->assertRedirect();

        $refundRequest->refresh();

        $this->assertSame('processing_gateway', $refundRequest->status);
        $this->assertSame('refund-'.$refundRequest->id, $refundRequest->refund_key);
        $this->assertSame('88', $refundRequest->gateway_refund_id);
    }

    #[Test]
    public function midtrans_refund_notification_finalizes_refund_request_and_transaction(): void
    {
        [$appointment, $user] = $this->createPaidAppointment(AppointmentStatus::Rejected);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $transaction = $appointment->transaction()->firstOrFail();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.refund-requests.store', $appointment), [
                'reason' => 'Saya ingin refund karena booking belum mendapatkan konfirmasi expert.',
            ])
            ->assertCreated();

        $refundRequest = AppointmentRefundRequest::query()->firstOrFail();

        Http::fake([
            "api.sandbox.midtrans.com/v2/KONEKTO-{$transaction->id}-{$appointment->id}/refund" => Http::response([
                'status_code' => '200',
                'transaction_status' => 'refund',
                'refund_chargeback_id' => 77,
                'refund_amount' => '504440.00',
                'refund_key' => 'refund-'.$refundRequest->id,
            ]),
        ]);

        $this
            ->actingAs($admin)
            ->post(route('admin.refund-requests.approve', $refundRequest), [
                'note' => 'Eligible sesuai policy.',
            ])
            ->assertRedirect();

        $payload = $this->signedPayload($transaction, $appointment, 'refund') + [
            'refund_key' => 'refund-'.$refundRequest->id,
            'refund_chargeback_id' => 77,
            'refund_amount' => '504440.00',
            'bank_confirmed_at' => '2026-06-12 10:00:00',
        ];

        $this
            ->postJson(route('payments.midtrans.notification'), $payload)
            ->assertOk();

        $refundRequest->refresh();
        $transaction->refresh();

        $this->assertSame('refunded', $refundRequest->status);
        $this->assertNull($refundRequest->waiting_on);
        $this->assertNotNull($refundRequest->bank_confirmed_at);
        $this->assertSame(PaymentStatus::Refunded, $transaction->payment_status);
        $this->assertNotNull($transaction->refunded_at);
        $this->assertSame('resolved', $refundRequest->supportCase()->firstOrFail()->status);
        $this->assertDatabaseHas('appointment_audit_events', [
            'appointment_id' => $appointment->id,
            'event_type' => AppointmentAuditLogger::REFUND_PROCESSED,
            'actor_role' => 'system',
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
            ->assertJsonCount(0, 'props.supportCases');
    }

    #[Test]
    public function admin_can_add_internal_support_note_and_resolve_case(): void
    {
        [$appointment, $user] = $this->createPaidAppointment(status: AppointmentStatus::Confirmed);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this
            ->actingAs($user)
            ->postJson(route('bookings.support-cases.store', $appointment), [
                'type' => 'manual_support',
                'category' => 'meeting_access',
                'description' => 'Saya butuh bantuan untuk akses meeting konsultasi.',
            ])
            ->assertCreated();

        $supportCase = $appointment->supportCases()->firstOrFail();

        $this
            ->actingAs($admin)
            ->post(route('admin.support-cases.notes.store', $supportCase), [
                'body' => 'User perlu dikirim ulang link meeting.',
            ])
            ->assertRedirect();

        $this
            ->actingAs($admin)
            ->post(route('admin.support-cases.resolve', $supportCase), [
                'reason' => 'Link meeting sudah dikirim ulang.',
            ])
            ->assertRedirect();

        $supportCase->refresh();

        $this->assertSame('resolved', $supportCase->status);
        $this->assertSame(2, $supportCase->notes()->count());
        $this->assertDatabaseHas('appointment_audit_events', [
            'appointment_id' => $appointment->id,
            'event_type' => AppointmentAuditLogger::SUPPORT_RESOLVED,
            'actor_role' => 'admin',
        ]);
    }

    #[Test]
    public function admin_can_resolve_expert_no_response_support_case_with_force_cancel_refund(): void
    {
        [$appointment, $user] = $this->createPaidAppointment(status: AppointmentStatus::PendingExpert);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $supportCase = AppointmentSupportCase::query()->create([
            'appointment_id' => $appointment->id,
            'user_id' => $user->id,
            'expert_id' => $appointment->expert_id,
            'type' => 'expert_no_response',
            'status' => 'open',
            'subject' => 'Expert tidak merespons',
            'description' => 'Expert tidak merespons hingga H-1',
        ]);

        $this
            ->actingAs($admin)
            ->post(route('admin.support-cases.resolve', $supportCase), [
                'reason' => 'Expert tidak merespons. Membatalkan booking dan mengembalikan dana 100%.',
                'resolution_action' => 'force_cancel_refund',
            ])
            ->assertRedirect();

        $supportCase->refresh();
        $appointment->refresh();

        $this->assertSame('resolved', $supportCase->status);
        $this->assertSame(AppointmentStatus::Cancelled, $appointment->status);
        $this->assertDatabaseHas('appointment_refund_requests', [
            'appointment_id' => $appointment->id,
            'status' => 'in_review',
        ]);
    }

    #[Test]
    public function reschedule_cutoffs_and_admin_override_note_are_enforced(): void
    {
        [$appointment, $user, $expert] = $this->createPaidAppointment(
            status: AppointmentStatus::Confirmed,
            appointmentDate: now()->addHours(12)->toDateString(),
        );
        $expert->user->assignRole('expert');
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
            ->assertUnprocessable()
            ->assertSee('Reschedule hanya tersedia maksimal H-24 sebelum sesi.');

        [$futureAppointment, $futureUser] = $this->createPaidAppointment(status: AppointmentStatus::Confirmed, appointmentDate: now()->addDays(3)->toDateString());

        $this
            ->actingAs($futureUser)
            ->postJson(route('bookings.reschedule-requests.store', $futureAppointment), [
                'requested_appointment_date' => now()->addDays(5)->toDateString(),
                'requested_start_time' => '09:00',
                'requested_end_time' => '10:00',
                'reason' => 'Saya perlu reschedule karena jadwal internal berubah mendadak.',
            ])
            ->assertCreated();

        $rescheduleRequest = AppointmentRescheduleRequest::query()->latest()->firstOrFail();

        $this
            ->actingAs($admin)
            ->post(route('admin.reschedule-requests.approve', $rescheduleRequest))
            ->assertUnprocessable()
            ->assertSee('Catatan keputusan wajib diisi untuk admin override.');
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

        foreach (range(0, 6) as $dayOfWeek) {
            ExpertAvailability::query()->create([
                'expert_id' => $expert->id,
                'day_of_week' => $dayOfWeek,
                'start_time' => '08:00',
                'end_time' => '18:00',
                'is_available' => true,
            ]);
        }

        $appointment = Appointment::query()->create([
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Standard Consultation',
            'appointment_date' => $appointmentDate ?? now()->addDays(3)->toDateString(),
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

    /**
     * @return array<string, string>
     */
    private function signedPayload(Transaction $transaction, Appointment $appointment, string $status): array
    {
        $payload = [
            'order_id' => "KONEKTO-{$transaction->id}-{$appointment->id}",
            'status_code' => '200',
            'gross_amount' => '504440.00',
            'payment_type' => 'qris',
            'transaction_status' => $status,
        ];

        $payload['signature_key'] = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'SB-Mid-server-test',
        );

        return $payload;
    }
}
