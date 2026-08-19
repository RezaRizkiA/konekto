<?php

declare(strict_types=1);

namespace App\Actions\Payments;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Events\AppointmentUpdated;
use App\Events\RefundRequestUpdated;
use App\Models\Appointment;
use App\Models\AppointmentRefundRequest;
use App\Models\Transaction;
use App\Services\Notifications\NotificationService;
use App\Support\AppointmentAuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class HandleMidtransNotificationAction
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function handle(array $payload): void
    {
        if (empty($payload['order_id'])) {
            Log::warning('Midtrans Webhook: Missing order_id in payload', ['payload' => $payload]);
            throw new HttpException(400, 'Missing order_id.');
        }

        if (empty($payload['transaction_status'])) {
            Log::warning('Midtrans Webhook: Missing transaction_status in payload', ['payload' => $payload]);
            throw new HttpException(400, 'Missing transaction_status.');
        }

        if (empty($payload['gross_amount'])) {
            Log::warning('Midtrans Webhook: Missing gross_amount in payload', ['payload' => $payload]);
            throw new HttpException(400, 'Missing gross_amount.');
        }

        $this->ensureValidSignature($payload);

        $mismatchException = null;

        DB::transaction(function () use ($payload, &$mismatchException): void {
            $transaction = $this->findTransactionForUpdate((string) ($payload['order_id'] ?? ''));

            if (! $transaction instanceof Transaction) {
                Log::warning('Midtrans Webhook: Transaction not found', [
                    'order_id' => $payload['order_id'] ?? null,
                    'payload' => $payload,
                ]);
                throw new HttpException(404, 'Transaction not found.');
            }

            try {
                $this->applyStatusPayload($transaction, $payload, 'midtrans_notification');
            } catch (HttpException $e) {
                if (in_array($e->getStatusCode(), [400, 422], true)) {
                    $mismatchException = $e;
                } else {
                    throw $e;
                }
            }
        }, 3);

        if ($mismatchException instanceof HttpException) {
            throw $mismatchException;
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function applyStatusPayload(Transaction $transaction, array $payload, string $metadataKey = 'midtrans_status'): void
    {
        $this->mergeMetadata($transaction, $payload, $metadataKey);

        $transaction->refresh();

        $status = (string) ($payload['transaction_status'] ?? '');

        if (in_array($status, ['refund', 'partial_refund', 'chargeback'], true)) {
            $this->markRefunded($transaction, $payload);

            return;
        }

        if (! in_array($transaction->payment_status, [
            PaymentStatus::Pending,
            PaymentStatus::Failed,
            PaymentStatus::Challenge,
        ], true)) {
            $this->mergeMetadata($transaction, $payload, $metadataKey.'_ignored');

            return;
        }

        match ($status) {
            'settlement', 'capture' => $this->markPaid($transaction, $payload, $metadataKey),
            'expire' => $this->markExpired($transaction),
            'cancel' => $this->markCancelled($transaction),
            'deny', 'failure' => $this->markFailed($transaction),
            'pending' => $this->markPending($transaction),
            default => $this->handleUnhandledStatus($status, $payload),
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function ensureValidSignature(array $payload): void
    {
        $serverKey = (string) config('services.midtrans.server_key');
        $expected = hash('sha512', ($payload['order_id'] ?? '').($payload['status_code'] ?? '').($payload['gross_amount'] ?? '').$serverKey);

        if (! hash_equals($expected, (string) ($payload['signature_key'] ?? ''))) {
            Log::warning('Midtrans Webhook: Invalid signature', [
                'order_id' => $payload['order_id'] ?? null,
                'payload' => $payload,
            ]);
            throw new HttpException(401, 'Invalid Midtrans signature.');
        }
    }

    private function findTransaction(string $orderId): ?Transaction
    {
        // Try direct column lookup first (highly indexed & fast)
        $transaction = Transaction::query()
            ->where('payment_gateway_order_id', $orderId)
            ->with('appointment')
            ->first();

        if ($transaction instanceof Transaction) {
            return $transaction;
        }

        // Fallback to metadata JSON path lookup
        $transaction = Transaction::query()
            ->where('metadata->order_id', $orderId)
            ->with('appointment')
            ->first();

        if ($transaction instanceof Transaction) {
            return $transaction;
        }

        // Fallback to regex parsing if order ID format changed/truncated but matching the legacy pattern.
        if (preg_match('/^KONEKTO-(\d+)-(\d+)(?:-.*)?$/', $orderId, $matches) === 1) {
            return Transaction::query()
                ->whereKey((int) $matches[1])
                ->where('appointment_id', (int) $matches[2])
                ->with('appointment')
                ->first();
        }

        return null;
    }

    private function findTransactionForUpdate(string $orderId): ?Transaction
    {
        // Try direct column lookup first (highly indexed & fast)
        $transaction = Transaction::query()
            ->where('payment_gateway_order_id', $orderId)
            ->lockForUpdate()
            ->first();

        // Fallback to metadata JSON path lookup
        if (! $transaction instanceof Transaction) {
            $transaction = Transaction::query()
                ->where('metadata->order_id', $orderId)
                ->lockForUpdate()
                ->first();
        }

        // Fallback to regex parsing if order ID format changed/truncated but matching the legacy pattern.
        if (! $transaction instanceof Transaction && preg_match('/^KONEKTO-(\d+)-(\d+)(?:-.*)?$/', $orderId, $matches) === 1) {
            $transaction = Transaction::query()
                ->whereKey((int) $matches[1])
                ->where('appointment_id', (int) $matches[2])
                ->lockForUpdate()
                ->first();
        }

        if ($transaction instanceof Transaction && $transaction->appointment !== null) {
            $appointment = Appointment::query()
                ->whereKey($transaction->appointment_id)
                ->lockForUpdate()
                ->first();
            $transaction->setRelation('appointment', $appointment);
        }

        return $transaction;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function markPaid(Transaction $transaction, array $payload, string $metadataKey): void
    {
        $appointment = $transaction->appointment;

        if (
            ! in_array($transaction->payment_status, [
                PaymentStatus::Pending,
                PaymentStatus::Failed,
                PaymentStatus::Challenge,
            ], true) ||
            $appointment?->status !== AppointmentStatus::PendingPayment
        ) {
            return;
        }

        if (($payload['fraud_status'] ?? '') === 'challenge') {
            Log::warning('Midtrans Webhook: Payment challenged', [
                'order_id' => $payload['order_id'] ?? null,
                'payload' => $payload,
            ]);
            $transaction->update([
                'payment_status' => PaymentStatus::Challenge,
            ]);
            $this->mergeMetadata($transaction, $payload, $metadataKey.'_challenge');

            return;
        }

        if (! $this->hasMatchingGrossAmount($transaction, $payload)) {
            Log::warning('Midtrans Webhook: Gross amount mismatch', [
                'order_id' => $payload['order_id'] ?? null,
                'expected' => $transaction->amount,
                'received' => $payload['gross_amount'] ?? null,
            ]);
            $this->mergeMetadata($transaction, $payload, $metadataKey.'_amount_mismatch');
            throw new HttpException(400, 'Gross amount mismatch.');
        }

        if (! $this->wasSettledBeforeExpiry($transaction, $payload)) {
            Log::warning('Midtrans Webhook: Settlement after expiry', [
                'order_id' => $payload['order_id'] ?? null,
                'expires_at' => $transaction->expires_at,
                'settlement_time' => $payload['settlement_time'] ?? $payload['transaction_time'] ?? null,
            ]);
            $this->mergeMetadata($transaction, $payload, $metadataKey.'_expired_settlement');
            throw new HttpException(400, 'Settlement after expiry.');
        }

        $transaction->update([
            'payment_status' => PaymentStatus::Paid,
            'paid_at' => Carbon::now(),
        ]);

        $appointment->update([
            'status' => AppointmentStatus::PendingExpert,
            'expert_payment_notified_at' => Carbon::now(),
        ]);

        $appointment->refresh();
        $appointment->loadMissing('expert.user');

        DB::afterCommit(function () use ($appointment): void {
            $this->notifications->create(
                user: $appointment->user_id,
                type: 'payment_success',
                title: 'Pembayaran berhasil',
                message: 'Booking Anda sudah dibayar and sedang menunggu konfirmasi expert.',
                actionUrl: route('user.appointment.show', ['appointment' => $appointment->id], false),
                actionText: 'Lihat Booking',
                data: ['appointment_id' => $appointment->id],
                priority: 'normal',
                icon: 'credit-card',
                notifiable: $appointment,
            );

            if ($appointment->expert?->user_id !== null) {
                $this->notifications->create(
                    user: $appointment->expert->user_id,
                    type: 'new_paid_appointment',
                    title: 'Booking baru menunggu konfirmasi',
                    message: 'User sudah membayar sesi. Mohon konfirmasi jadwal konsultasi.',
                    actionUrl: route('expert.dashboard', absolute: false),
                    actionText: 'Buka Dashboard',
                    data: ['appointment_id' => $appointment->id],
                    priority: 'high',
                    icon: 'calendar-check',
                    notifiable: $appointment,
                );
            }

            broadcast(new AppointmentUpdated($appointment, 'payment_paid'));
        });

        AppointmentAuditLogger::log(
            appointment: $appointment,
            eventType: AppointmentAuditLogger::PAYMENT_COMPLETED,
            actorRole: 'system',
            metadata: [
                'transaction_id' => $transaction->id,
                'amount' => $transaction->amount,
            ],
        );
    }

    private function markExpired(Transaction $transaction): void
    {
        $transaction->update(['payment_status' => PaymentStatus::Expired]);

        $appointment = $transaction->appointment;

        if (
            $appointment?->status === AppointmentStatus::PendingPayment &&
            ! $appointment->transactions()
                ->whereIn('payment_status', [PaymentStatus::Pending, PaymentStatus::Paid])
                ->exists()
        ) {
            $appointment->update(['status' => AppointmentStatus::Expired]);

            AppointmentAuditLogger::log(
                appointment: $appointment,
                eventType: AppointmentAuditLogger::PAYMENT_EXPIRED,
                actorRole: 'system',
            );
        }
    }

    private function markCancelled(Transaction $transaction): void
    {
        $transaction->update(['payment_status' => PaymentStatus::Cancelled]);

        $appointment = $transaction->appointment;

        if (
            $appointment?->status === AppointmentStatus::PendingPayment &&
            ! $appointment->transactions()
                ->whereIn('payment_status', [PaymentStatus::Pending, PaymentStatus::Paid])
                ->exists()
        ) {
            $appointment->update(['status' => AppointmentStatus::Cancelled]);
        }
    }

    private function markFailed(Transaction $transaction): void
    {
        $transaction->update(['payment_status' => PaymentStatus::Failed]);
    }

    private function markPending(Transaction $transaction): void
    {
        $transaction->update(['payment_status' => PaymentStatus::Pending]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function markRefunded(Transaction $transaction, array $payload): void
    {
        $bankConfirmedAt = $this->bankConfirmedAt($payload);
        $refundAmount = isset($payload['refund_amount']) ? (float) $payload['refund_amount'] : (float) ($transaction->refund_amount ?? 0);
        $isFullRefund = (int) round($refundAmount) >= (int) round((float) $transaction->amount);

        $transaction->update([
            'payment_status' => PaymentStatus::Refunded,
            'refund_amount' => $refundAmount > 0 ? $refundAmount : $transaction->refund_amount,
            'refunded_at' => $bankConfirmedAt ?? now(),
        ]);

        $refundRequest = $this->findRefundRequest($transaction, $payload);

        if ($refundRequest instanceof AppointmentRefundRequest) {
            $refundRequest->loadMissing('supportCase');
            $refundRequest->forceFill([
                'status' => $isFullRefund ? 'refunded' : 'partial_refunded',
                'waiting_on' => null,
                'gateway_refund_id' => isset($payload['refund_chargeback_id']) ? (string) $payload['refund_chargeback_id'] : $refundRequest->gateway_refund_id,
                'gateway_status' => (string) ($payload['transaction_status'] ?? 'refund'),
                'gateway_response' => $payload,
                'gateway_error' => null,
                'gateway_processed_at' => now(),
                'bank_confirmed_at' => $bankConfirmedAt,
            ])->save();

            $refundRequest->supportCase?->forceFill([
                'status' => 'resolved',
                'resolved_at' => now(),
            ])->save();

            DB::afterCommit(function () use ($refundRequest): void {
                broadcast(new RefundRequestUpdated($refundRequest, 'refunded'));
            });

            AppointmentAuditLogger::log(
                appointment: $refundRequest->appointment_id,
                eventType: AppointmentAuditLogger::REFUND_PROCESSED,
                actorRole: 'system',
                metadata: [
                    'refund_request_id' => $refundRequest->id,
                    'refund_amount' => $refundAmount,
                    'bank_confirmed_at' => $bankConfirmedAt?->toISOString(),
                ],
            );
        }

        if (
            $transaction->appointment !== null &&
            ! in_array($transaction->appointment->status, [
                AppointmentStatus::Completed,
                AppointmentStatus::Cancelled,
                AppointmentStatus::Expired,
            ], true)
        ) {
            $transaction->appointment->update(['status' => AppointmentStatus::Cancelled]);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function findRefundRequest(Transaction $transaction, array $payload): ?AppointmentRefundRequest
    {
        $refundKey = $payload['refund_key'] ?? null;

        if (is_string($refundKey) && $refundKey !== '') {
            $request = AppointmentRefundRequest::query()
                ->where('transaction_id', $transaction->id)
                ->where('refund_key', $refundKey)
                ->latest()
                ->first();

            if ($request instanceof AppointmentRefundRequest) {
                return $request;
            }
        }

        return AppointmentRefundRequest::query()
            ->where('transaction_id', $transaction->id)
            ->whereIn('status', ['processing_gateway', 'failed_gateway'])
            ->latest()
            ->first();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function bankConfirmedAt(array $payload): ?Carbon
    {
        if (isset($payload['bank_confirmed_at']) && is_string($payload['bank_confirmed_at']) && $payload['bank_confirmed_at'] !== '') {
            return Carbon::parse($payload['bank_confirmed_at']);
        }

        foreach (($payload['refunds'] ?? []) as $refund) {
            if (is_array($refund) && isset($refund['bank_confirmed_at']) && is_string($refund['bank_confirmed_at']) && $refund['bank_confirmed_at'] !== '') {
                return Carbon::parse($refund['bank_confirmed_at']);
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function mergeMetadata(Transaction $transaction, array $payload, string $key): void
    {
        $metadata = $transaction->metadata ?? [];
        $metadata[$key] = $payload;
        $updates = ['metadata' => $metadata];

        $paymentMethod = $this->paymentMethodFromPayload($payload);

        if ($paymentMethod instanceof PaymentMethod) {
            $updates['payment_method'] = $paymentMethod->value;
        }

        $transaction->update($updates);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function paymentMethodFromPayload(array $payload): ?PaymentMethod
    {
        return match ((string) ($payload['payment_type'] ?? '')) {
            'credit_card' => PaymentMethod::CreditCard,
            'bank_transfer', 'echannel', 'permata_va', 'bca_va', 'bni_va', 'bri_va' => PaymentMethod::BankTransfer,
            'gopay', 'shopeepay', 'dana', 'ovo', 'linkaja' => PaymentMethod::EWallet,
            'qris' => PaymentMethod::QRIS,
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function hasMatchingGrossAmount(Transaction $transaction, array $payload): bool
    {
        $grossAmount = $payload['gross_amount'] ?? null;

        if ($grossAmount === null || $grossAmount === '') {
            return false;
        }

        return (int) round((float) $grossAmount) === (int) round((float) $transaction->amount);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function wasSettledBeforeExpiry(Transaction $transaction, array $payload): bool
    {
        if ($transaction->expires_at === null) {
            return true;
        }

        $settlementTime = $payload['settlement_time'] ?? $payload['transaction_time'] ?? null;

        if (! is_string($settlementTime) || $settlementTime === '') {
            return Carbon::now()->lessThanOrEqualTo($transaction->expires_at);
        }

        return Carbon::parse($settlementTime)->lessThanOrEqualTo($transaction->expires_at);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function handleUnhandledStatus(string $status, array $payload): void
    {
        Log::warning('Midtrans Webhook: Unhandled or unrecognized status received', [
            'status' => $status,
            'order_id' => $payload['order_id'] ?? null,
        ]);
        throw new HttpException(422, 'Unhandled or unrecognized transaction status.');
    }
}

