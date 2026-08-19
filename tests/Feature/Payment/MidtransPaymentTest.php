<?php

namespace Tests\Feature\Payment;

use App\Actions\Bookings\ExpirePendingPaymentAppointmentsAction;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\ConsultationPackage;
use App\Models\Expert;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MidtransPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);

        Config::set('services.midtrans.server_key', 'SB-Mid-server-test');
        Config::set('services.midtrans.base_url', 'https://api.sandbox.midtrans.com');
        Config::set('services.midtrans.snap_base_url', 'https://app.sandbox.midtrans.com');
        Config::set('services.midtrans.payment_expiry_minutes', 15);
        Config::set('services.midtrans.notification_url');
        Config::set('scout.driver', 'null');
    }

    #[Test]
    public function snap_token_endpoint_creates_midtrans_snap_transaction(): void
    {
        $this->travelTo('2026-06-01 08:00:00');
        [$user, $appointment] = $this->createPendingPaymentAppointment();

        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-1',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-1',
            ], 201),
        ]);

        $response = $this
            ->actingAs($user)
            ->postJson(route('bookings.midtrans.snap-token', $appointment));

        $response
            ->assertOk()
            ->assertJsonPath('snap.token', 'snap-token-1')
            ->assertJsonPath('snap.redirectUrl', 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-1')
            ->assertJsonPath('snap.expiresAt', '2026-06-01 08:15:00');

        $transaction = $appointment->transaction()->firstOrFail();

        $this->assertSame('midtrans', $transaction->payment_gateway);
        $this->assertSame('snap-token-1', $transaction->payment_gateway_ref);
        $this->assertSame('https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-1', $transaction->payment_url);
        $this->assertSame('snap-token-1', $transaction->metadata['snap']['token']);
        $this->assertSame('2026-06-01 08:15:00', $transaction->metadata['snap']['expiresAt']);

        Http::assertSent(fn (Request $request): bool => $request['transaction_details']['order_id'] === "KONEKTO-{$transaction->id}-{$appointment->id}"
            && $request['transaction_details']['gross_amount'] === 504440
            && $request['item_details'] === [
                [
                    'id' => 'appointment-'.$appointment->id,
                    'price' => 500000,
                    'quantity' => 1,
                    'name' => 'Standard Consultation',
                ],
                [
                    'id' => 'service-fee',
                    'price' => 4440,
                    'quantity' => 1,
                    'name' => 'Service Fee',
                ],
            ]
            && $request['expiry'] === [
                'start_time' => '2026-06-01 08:00:00 +0700',
                'duration' => 15,
                'unit' => 'minute',
            ]);
    }

    #[Test]
    public function snap_token_expiry_duration_uses_remaining_payment_window(): void
    {
        $this->travelTo('2026-06-01 08:00:00');
        [$user, $appointment] = $this->createPendingPaymentAppointment();
        $appointment->update(['payment_expires_at' => now()->addMinutes(5)]);
        $appointment->transaction()->update(['expires_at' => now()->addMinutes(5)]);

        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-short',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-short',
            ], 201),
        ]);

        $response = $this
            ->actingAs($user)
            ->postJson(route('bookings.midtrans.snap-token', $appointment));

        $response
            ->assertOk()
            ->assertJsonPath('snap.expiresAt', '2026-06-01 08:05:00');

        Http::assertSent(fn (Request $request): bool => $request['expiry'] === [
            'start_time' => '2026-06-01 08:00:00 +0700',
            'duration' => 5,
            'unit' => 'minute',
        ]);
    }

    #[Test]
    public function snap_transaction_overrides_notification_url_when_configured(): void
    {
        [$user, $appointment] = $this->createPendingPaymentAppointment();

        Config::set(
            'services.midtrans.notification_url',
            'https://konekto-tunnel.trycloudflare.com/payments/midtrans/notification'
        );

        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-with-webhook',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-with-webhook',
            ], 201),
        ]);

        $this
            ->actingAs($user)
            ->postJson(route('bookings.midtrans.snap-token', $appointment))
            ->assertOk();

        Http::assertSent(fn (Request $request): bool => $request->hasHeader(
            'X-Override-Notification',
            'https://konekto-tunnel.trycloudflare.com/payments/midtrans/notification'
        ));
    }

    #[Test]
    public function checkout_page_is_forbidden_for_non_owner(): void
    {
        [, $appointment] = $this->createPendingPaymentAppointment();
        $otherUser = User::factory()->create();
        $otherUser->assignRole('user');

        $response = $this
            ->actingAs($otherUser)
            ->get(route('bookings.checkout', $appointment));

        $response->assertForbidden();
    }

    #[Test]
    public function checkout_page_redirects_to_booking_detail_after_payment_is_final(): void
    {
        [$user, $appointment] = $this->createPendingPaymentAppointment();

        $appointment->update(['status' => AppointmentStatus::PendingExpert]);
        $appointment->transaction()->update(['payment_status' => PaymentStatus::Paid]);

        $response = $this
            ->actingAs($user)
            ->get(route('bookings.checkout', $appointment));

        $response
            ->assertRedirect(route('user.appointment.show', $appointment))
            ->assertSessionHas('success', 'Pembayaran pesanan ini sudah berhasil.');
    }

    #[Test]
    public function checkout_page_redirects_with_deadline_message_when_payment_expired(): void
    {
        [$user, $appointment] = $this->createPendingPaymentAppointment();

        $appointment->update(['status' => AppointmentStatus::Expired]);

        $response = $this
            ->actingAs($user)
            ->get(route('bookings.checkout', $appointment));

        $response
            ->assertRedirect(route('user.appointment.show', $appointment))
            ->assertSessionHas('warning', 'Batas pembayaran pesanan ini sudah berakhir.');
    }

    #[Test]
    public function checkout_page_displays_service_fee_and_total_payment(): void
    {
        [$user, $appointment] = $this->createPendingPaymentAppointment();

        $response = $this
            ->actingAs($user)
            ->get(route('bookings.checkout', $appointment));

        $response
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('booking.formattedServiceFee', 'Rp 4.440')
                ->where('booking.formattedTotalPayment', 'Rp 504.440')
            );
    }

    #[Test]
    public function pending_payment_booking_can_be_cancelled_by_owner(): void
    {
        [$user, $appointment] = $this->createPendingPaymentAppointment();

        $response = $this
            ->actingAs($user)
            ->post(route('bookings.cancel', $appointment));

        $response->assertRedirect(route('user.appointment.show', $appointment, absolute: false));

        $appointment->refresh();
        $transaction = $appointment->transaction()->firstOrFail();

        $this->assertSame(AppointmentStatus::Cancelled, $appointment->status);
        $this->assertSame($user->id, $appointment->cancelled_by_user_id);
        $this->assertSame('Dibatalkan oleh user sebelum pembayaran.', $appointment->cancellation_reason);
        $this->assertNotNull($appointment->cancelled_at);
        $this->assertSame(PaymentStatus::Cancelled, $transaction->payment_status);
        $this->assertSame($user->id, $transaction->metadata['cancelled_by_user_id']);
        $this->assertSame('Dibatalkan oleh user sebelum pembayaran.', $transaction->metadata['cancellation_reason']);
        $this->assertNotEmpty($transaction->metadata['cancelled_at']);
    }

    #[Test]
    public function pending_payment_booking_cannot_be_cancelled_by_non_owner(): void
    {
        [, $appointment] = $this->createPendingPaymentAppointment();
        $otherUser = User::factory()->create();
        $otherUser->assignRole('user');

        $response = $this
            ->actingAs($otherUser)
            ->post(route('bookings.cancel', $appointment));

        $response->assertForbidden();
        $this->assertSame(AppointmentStatus::PendingPayment, $appointment->fresh()->status);
        $this->assertSame(PaymentStatus::Pending, $appointment->transaction()->firstOrFail()->payment_status);
    }

    #[Test]
    public function paid_booking_cannot_be_cancelled_from_checkout_flow(): void
    {
        [$user, $appointment] = $this->createPendingPaymentAppointment();
        $appointment->update(['status' => AppointmentStatus::PendingExpert]);
        $appointment->transaction()->update(['payment_status' => PaymentStatus::Paid]);

        $response = $this
            ->actingAs($user)
            ->post(route('bookings.cancel', $appointment));

        $response->assertSessionHasErrors('booking');
        $this->assertSame(AppointmentStatus::PendingExpert, $appointment->fresh()->status);
        $this->assertSame(PaymentStatus::Paid, $appointment->transaction()->firstOrFail()->payment_status);
    }

    #[Test]
    public function snap_token_endpoint_is_forbidden_for_non_owner(): void
    {
        [, $appointment] = $this->createPendingPaymentAppointment();
        $otherUser = User::factory()->create();
        $otherUser->assignRole('user');

        $response = $this
            ->actingAs($otherUser)
            ->postJson(route('bookings.midtrans.snap-token', $appointment));

        $response->assertForbidden();
    }

    #[Test]
    public function snap_token_endpoint_rejects_final_transaction(): void
    {
        [$user, $appointment] = $this->createPendingPaymentAppointment();
        $appointment->update(['status' => AppointmentStatus::PendingExpert]);
        $appointment->transaction()->update(['payment_status' => PaymentStatus::Paid]);

        $response = $this
            ->actingAs($user)
            ->postJson(route('bookings.midtrans.snap-token', $appointment));

        $response->assertUnprocessable();
    }

    #[Test]
    public function snap_token_endpoint_reuses_active_pending_snap_token(): void
    {
        [$user, $appointment] = $this->createPendingPaymentAppointment();
        $transaction = $appointment->transaction()->firstOrFail();

        $transaction->update([
            'payment_gateway' => 'midtrans',
            'payment_gateway_ref' => 'snap-token-existing',
            'payment_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-existing',
            'metadata' => array_merge($transaction->metadata ?? [], [
                'snap' => [
                    'token' => 'snap-token-existing',
                    'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-existing',
                    'expiresAt' => $transaction->expires_at?->format('Y-m-d H:i:s'),
                ],
            ]),
        ]);

        Http::fake();

        $response = $this
            ->actingAs($user)
            ->postJson(route('bookings.midtrans.snap-token', $appointment));

        $response
            ->assertOk()
            ->assertJsonPath('transaction.id', $transaction->id)
            ->assertJsonPath('snap.token', 'snap-token-existing');

        Http::assertNothingSent();
    }

    #[Test]
    public function failed_payment_without_active_snap_token_creates_new_retry_transaction(): void
    {
        [$user, $appointment] = $this->createPendingPaymentAppointment();
        $transaction = $appointment->transaction()->firstOrFail();
        $payload = $this->signedPayload($transaction, $appointment, 'deny');

        $response = $this->postJson(route('payments.midtrans.notification'), $payload);

        $response->assertOk();
        $this->assertSame(PaymentStatus::Failed, $transaction->fresh()->payment_status);
        $this->assertSame(AppointmentStatus::PendingPayment, $appointment->fresh()->status);

        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-retry',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-retry',
            ], 201),
        ]);

        $retryResponse = $this
            ->actingAs($user)
            ->postJson(route('bookings.midtrans.snap-token', $appointment));

        $retryResponse
            ->assertOk()
            ->assertJsonPath('snap.token', 'snap-token-retry');

        $this->assertSame(2, $appointment->transactions()->count());
        $latestTransaction = $appointment->transaction()->firstOrFail();
        $this->assertNotSame($transaction->id, $latestTransaction->id);
        $this->assertSame(PaymentStatus::Pending, $latestTransaction->payment_status);
        $this->assertSame($transaction->id, $latestTransaction->metadata['retry_of_transaction_id']);
    }

    #[Test]
    public function failed_payment_reuses_active_snap_token(): void
    {
        [$user, $appointment] = $this->createPendingPaymentAppointment();
        $transaction = $appointment->transaction()->firstOrFail();
        $transaction->update([
            'payment_gateway' => 'midtrans',
            'payment_gateway_ref' => 'snap-token-failed',
            'payment_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-failed',
            'metadata' => array_merge($transaction->metadata ?? [], [
                'snap' => [
                    'token' => 'snap-token-failed',
                    'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-failed',
                    'expiresAt' => $transaction->expires_at?->format('Y-m-d H:i:s'),
                ],
            ]),
        ]);

        $this->postJson(
            route('payments.midtrans.notification'),
            $this->signedPayload($transaction, $appointment, 'deny'),
        )->assertOk();

        Http::fake();

        $response = $this
            ->actingAs($user)
            ->postJson(route('bookings.midtrans.snap-token', $appointment));

        $response
            ->assertOk()
            ->assertJsonPath('transaction.id', $transaction->id)
            ->assertJsonPath('transaction.paymentStatus', 'failed')
            ->assertJsonPath('snap.token', 'snap-token-failed');

        $this->assertSame(1, $appointment->transactions()->count());
        Http::assertNothingSent();
    }

    #[Test]
    public function failed_payment_remains_retryable_from_checkout_and_booking_detail(): void
    {
        $this->travelTo('2026-06-01 08:00:00');
        [$user, $appointment] = $this->createPendingPaymentAppointment();
        $appointment->transaction()->update(['payment_status' => PaymentStatus::Failed]);

        $this->actingAs($user)
            ->get(route('bookings.checkout', $appointment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('booking.transaction.paymentStatus', 'failed')
                ->where('booking.canRetryPayment', true)
                ->where('booking.canContinuePayment', true)
            );

        $this->actingAs($user)
            ->get(route('user.appointment.show', $appointment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('booking.transaction.paymentStatus', 'failed')
                ->where('booking.canRetryPayment', true)
                ->where('booking.canContinuePayment', true)
            );
    }

    #[Test]
    public function sync_status_endpoint_fetches_midtrans_status_and_marks_paid(): void
    {
        [$user, $appointment] = $this->createPendingPaymentAppointment();
        $transaction = $appointment->transaction()->firstOrFail();

        Http::fake([
            "api.sandbox.midtrans.com/v2/KONEKTO-{$transaction->id}-{$appointment->id}/status" => Http::response([
                'order_id' => "KONEKTO-{$transaction->id}-{$appointment->id}",
                'status_code' => '200',
                'gross_amount' => '504440.00',
                'payment_type' => 'qris',
                'transaction_status' => 'settlement',
            ]),
        ]);

        $response = $this
            ->actingAs($user)
            ->postJson(route('bookings.midtrans.sync-status', $appointment));

        $response
            ->assertOk()
            ->assertJsonPath('transaction.paymentStatus', 'paid')
            ->assertJsonPath('appointment.status', 'pending_expert');

        $transaction->refresh();

        $this->assertSame(PaymentStatus::Paid, $transaction->payment_status);
        $this->assertSame(AppointmentStatus::PendingExpert, $appointment->fresh()->status);
        $this->assertSame(PaymentMethod::QRIS, $transaction->payment_method);
        $this->assertSame('settlement', $transaction->metadata['midtrans_status']['transaction_status']);
        $this->assertSame('qris', $transaction->metadata['midtrans_status']['payment_type']);
    }

    #[Test]
    public function webhook_rejects_invalid_signature(): void
    {
        [, $appointment] = $this->createPendingPaymentAppointment();
        $transaction = $appointment->transaction()->firstOrFail();

        $response = $this->postJson(route('payments.midtrans.notification'), [
            'order_id' => "KONEKTO-{$transaction->id}-{$appointment->id}",
            'status_code' => '200',
            'gross_amount' => '500000.00',
            'transaction_status' => 'settlement',
            'signature_key' => 'invalid',
        ]);

        $response->assertUnauthorized();
        $this->assertSame(PaymentStatus::Pending, $transaction->fresh()->payment_status);
    }

    #[Test]
    public function settlement_webhook_marks_transaction_paid_and_appointment_pending_expert(): void
    {
        [, $appointment] = $this->createPendingPaymentAppointment();
        $transaction = $appointment->transaction()->firstOrFail();
        $payload = $this->signedPayload($transaction, $appointment, 'settlement');

        $response = $this->postJson(route('payments.midtrans.notification'), $payload);

        $response->assertOk();
        $transaction->refresh();

        $this->assertSame(PaymentStatus::Paid, $transaction->payment_status);
        $this->assertSame(PaymentMethod::QRIS, $transaction->payment_method);
        $this->assertSame(AppointmentStatus::PendingExpert, $appointment->fresh()->status);
    }

    #[Test]
    public function settlement_webhook_with_amount_mismatch_is_ignored(): void
    {
        [, $appointment] = $this->createPendingPaymentAppointment();
        $transaction = $appointment->transaction()->firstOrFail();
        $payload = $this->signedPayload($transaction, $appointment, 'settlement', grossAmount: '1.00');

        $response = $this->postJson(route('payments.midtrans.notification'), $payload);

        $response->assertStatus(400);
        $transaction->refresh();

        $this->assertSame(PaymentStatus::Pending, $transaction->payment_status);
        $this->assertSame(AppointmentStatus::PendingPayment, $appointment->fresh()->status);
        $this->assertSame('1.00', $transaction->metadata['midtrans_notification_amount_mismatch']['gross_amount']);
    }

    #[Test]
    public function settlement_webhook_after_transaction_expiry_is_ignored(): void
    {
        $this->travelTo('2026-06-01 08:20:00');
        [, $appointment] = $this->createPendingPaymentAppointment();
        $transaction = $appointment->transaction()->firstOrFail();
        $transaction->update(['expires_at' => '2026-06-01 08:15:00']);
        $payload = $this->signedPayload(
            transaction: $transaction,
            appointment: $appointment,
            status: 'settlement',
            settlementTime: '2026-06-01 08:16:00',
        );

        $response = $this->postJson(route('payments.midtrans.notification'), $payload);

        $response->assertStatus(400);
        $transaction->refresh();

        $this->assertSame(PaymentStatus::Pending, $transaction->payment_status);
        $this->assertSame(AppointmentStatus::PendingPayment, $appointment->fresh()->status);
        $this->assertSame('2026-06-01 08:16:00', $transaction->metadata['midtrans_notification_expired_settlement']['settlement_time']);
    }

    #[Test]
    public function settlement_webhook_can_recover_failed_transaction_from_same_snap_session(): void
    {
        [, $appointment] = $this->createPendingPaymentAppointment();
        $transaction = $appointment->transaction()->firstOrFail();
        $transaction->update(['payment_status' => PaymentStatus::Failed]);
        $payload = $this->signedPayload($transaction, $appointment, 'settlement');

        $response = $this->postJson(route('payments.midtrans.notification'), $payload);

        $response->assertOk();
        $transaction->refresh();

        $this->assertSame(PaymentStatus::Paid, $transaction->payment_status);
        $this->assertSame(AppointmentStatus::PendingExpert, $appointment->fresh()->status);
    }

    #[Test]
    public function sync_status_can_recover_failed_transaction_after_successful_retry(): void
    {
        [$user, $appointment] = $this->createPendingPaymentAppointment();
        $transaction = $appointment->transaction()->firstOrFail();
        $transaction->update(['payment_status' => PaymentStatus::Failed]);

        Http::fake([
            "api.sandbox.midtrans.com/v2/KONEKTO-{$transaction->id}-{$appointment->id}/status" => Http::response([
                'order_id' => "KONEKTO-{$transaction->id}-{$appointment->id}",
                'status_code' => '200',
                'gross_amount' => '504440.00',
                'payment_type' => 'credit_card',
                'transaction_status' => 'settlement',
            ]),
        ]);

        $this
            ->actingAs($user)
            ->postJson(route('bookings.midtrans.sync-status', $appointment))
            ->assertOk()
            ->assertJsonPath('transaction.paymentStatus', 'paid')
            ->assertJsonPath('appointment.status', 'pending_expert');

        $this->assertSame(PaymentStatus::Paid, $transaction->fresh()->payment_status);
        $this->assertSame(AppointmentStatus::PendingExpert, $appointment->fresh()->status);
    }

    #[Test]
    public function settlement_webhook_cannot_reopen_cancelled_transaction(): void
    {
        [, $appointment] = $this->createPendingPaymentAppointment();
        $transaction = $appointment->transaction()->firstOrFail();
        $transaction->update(['payment_status' => PaymentStatus::Cancelled]);
        $payload = $this->signedPayload($transaction, $appointment, 'settlement');

        $this
            ->postJson(route('payments.midtrans.notification'), $payload)
            ->assertOk();

        $transaction->refresh();

        $this->assertSame(PaymentStatus::Cancelled, $transaction->payment_status);
        $this->assertSame(AppointmentStatus::PendingPayment, $appointment->fresh()->status);
        $this->assertSame('settlement', $transaction->metadata['midtrans_notification_ignored']['transaction_status']);
    }

    #[Test]
    public function expire_webhook_marks_transaction_and_appointment_expired(): void
    {
        [, $appointment] = $this->createPendingPaymentAppointment();
        $transaction = $appointment->transaction()->firstOrFail();
        $payload = $this->signedPayload($transaction, $appointment, 'expire');

        $response = $this->postJson(route('payments.midtrans.notification'), $payload);

        $response->assertOk();
        $this->assertSame(PaymentStatus::Expired, $transaction->fresh()->payment_status);
        $this->assertSame(AppointmentStatus::Expired, $appointment->fresh()->status);
    }

    #[Test]
    public function expired_payment_deadline_expires_appointment_and_pending_transaction(): void
    {
        [$user, $appointment] = $this->createPendingPaymentAppointment();
        $appointment->update(['payment_expires_at' => now()->subMinute()]);
        $appointment->transaction()->update(['expires_at' => now()->subMinute()]);

        $expiredCount = app(ExpirePendingPaymentAppointmentsAction::class)->handle();

        $this->assertSame(1, $expiredCount);
        $this->assertSame(AppointmentStatus::Expired, $appointment->fresh()->status);
        $this->assertSame(PaymentStatus::Expired, $appointment->transaction()->firstOrFail()->payment_status);

        $response = $this
            ->actingAs($user)
            ->get(route('bookings.checkout', $appointment));

        $response->assertRedirect(route('user.appointment.show', $appointment));
    }

    #[Test]
    public function challenge_webhook_marks_transaction_challenge(): void
    {
        [, $appointment] = $this->createPendingPaymentAppointment();
        $transaction = $appointment->transaction()->firstOrFail();
        $payload = $this->signedPayload($transaction, $appointment, 'settlement');
        $payload['fraud_status'] = 'challenge';

        // Re-hash with the new signature
        $payload['signature_key'] = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'SB-Mid-server-test',
        );

        $response = $this->postJson(route('payments.midtrans.notification'), $payload);

        $response->assertOk();
        $transaction->refresh();

        $this->assertSame(PaymentStatus::Challenge, $transaction->payment_status);
        $this->assertSame(AppointmentStatus::PendingPayment, $appointment->fresh()->status);
    }

    #[Test]
    public function webhook_requires_complete_payload(): void
    {
        $payloads = [
            ['transaction_status' => 'settlement', 'gross_amount' => '100.00'], // missing order_id
            ['order_id' => 'KONEKTO-1-1', 'gross_amount' => '100.00'], // missing transaction_status
            ['order_id' => 'KONEKTO-1-1', 'transaction_status' => 'settlement'], // missing gross_amount
        ];

        foreach ($payloads as $payload) {
            $this->postJson(route('payments.midtrans.notification'), $payload)
                ->assertStatus(400);
        }
    }

    #[Test]
    public function cancel_booking_calls_midtrans_cancel_api(): void
    {
        [$user, $appointment] = $this->createPendingPaymentAppointment();
        $transaction = $appointment->transaction()->firstOrFail();

        // Update transaction order ID to test lookup consistency
        $orderId = "KONEKTO-{$transaction->id}-{$appointment->id}-test";
        $transaction->update(['payment_gateway_order_id' => $orderId]);

        Http::fake([
            "api.sandbox.midtrans.com/v2/{$orderId}/cancel" => Http::response([], 200),
        ]);

        $response = $this
            ->actingAs($user)
            ->post(route('bookings.cancel', $appointment));

        $response->assertRedirect();

        Http::assertSent(fn (Request $request): bool => $request->url() === "https://api.sandbox.midtrans.com/v2/{$orderId}/cancel"
            && $request->method() === 'POST'
        );
    }

    /**
     * @return array{0:User,1:Appointment}
     */
    private function createPendingPaymentAppointment(): array
    {
        $user = User::factory()->create();
        $user->assignRole('user');

        $expert = Expert::factory()->approved()->create();
        $package = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'name' => 'Standard Consultation',
            'duration_minutes' => 60,
            'price' => 500000,
            'is_active' => true,
        ]);

        $appointment = Appointment::query()->create([
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'consultation_package_id' => $package->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Standard Consultation',
            'appointment_date' => '2026-06-01',
            'start_time' => '08:00',
            'end_time' => '09:00',
            'duration_minutes' => 60,
            'status' => AppointmentStatus::PendingPayment,
            'price' => 500000,
            'currency' => 'IDR',
            'payment_expires_at' => now()->addMinutes(15),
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
            'payment_status' => PaymentStatus::Pending,
            'expires_at' => now()->addMinutes(15),
            'metadata' => [
                'payment_gateway_fee_base' => 4000,
                'payment_gateway_fee_vat' => 440,
                'payment_gateway_fee_vat_rate' => 11,
            ],
        ]);

        return [$user, $appointment];
    }

    /**
     * @return array<string, string>
     */
    private function signedPayload(
        Transaction $transaction,
        Appointment $appointment,
        string $status,
        string $grossAmount = '504440.00',
        ?string $settlementTime = null,
    ): array {
        $payload = [
            'order_id' => "KONEKTO-{$transaction->id}-{$appointment->id}",
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'payment_type' => 'qris',
            'transaction_status' => $status,
        ];

        if ($settlementTime !== null) {
            $payload['settlement_time'] = $settlementTime;
        }

        $payload['signature_key'] = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'SB-Mid-server-test',
        );

        return $payload;
    }
}
