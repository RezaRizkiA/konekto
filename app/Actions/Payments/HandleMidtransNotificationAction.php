<?php

declare(strict_types=1);

namespace App\Actions\Payments;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Events\AppointmentUpdated;
use App\Models\Transaction;
use App\Services\Notifications\NotificationService;
use App\Support\AppointmentAuditLogger;
use Illuminate\Support\Carbon;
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
        $this->ensureValidSignature($payload);

        $transaction = $this->findTransaction((string) ($payload['order_id'] ?? ''));

        if (! $transaction instanceof Transaction) {
            throw new HttpException(404, 'Transaction not found.');
        }

        $this->applyStatusPayload($transaction, $payload, 'midtrans_notification');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function applyStatusPayload(Transaction $transaction, array $payload, string $metadataKey = 'midtrans_status'): void
    {
        $this->mergeMetadata($transaction, $payload, $metadataKey);

        $transaction->refresh();

        if ($transaction->payment_status !== PaymentStatus::Pending) {
            $this->mergeMetadata($transaction, $payload, $metadataKey.'_ignored');

            return;
        }

        $status = (string) ($payload['transaction_status'] ?? '');

        match ($status) {
            'settlement', 'capture' => $this->markPaid($transaction, $payload, $metadataKey),
            'expire' => $this->markExpired($transaction),
            'cancel' => $this->markCancelled($transaction),
            'deny', 'failure' => $this->markFailed($transaction),
            'refund', 'partial_refund' => $this->markRefunded($transaction),
            default => null,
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
            throw new HttpException(401, 'Invalid Midtrans signature.');
        }
    }

    private function findTransaction(string $orderId): ?Transaction
    {
        if (preg_match('/^KONEKTO-(\d+)-(\d+)$/', $orderId, $matches) !== 1) {
            return null;
        }

        return Transaction::query()
            ->whereKey((int) $matches[1])
            ->where('appointment_id', (int) $matches[2])
            ->with('appointment')
            ->first();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function markPaid(Transaction $transaction, array $payload, string $metadataKey): void
    {
        $appointment = $transaction->appointment;

        if (
            $transaction->payment_status !== PaymentStatus::Pending ||
            $appointment?->status !== AppointmentStatus::PendingPayment
        ) {
            return;
        }

        if (! $this->hasMatchingGrossAmount($transaction, $payload)) {
            $this->mergeMetadata($transaction, $payload, $metadataKey.'_amount_mismatch');

            return;
        }

        if (! $this->wasSettledBeforeExpiry($transaction, $payload)) {
            $this->mergeMetadata($transaction, $payload, $metadataKey.'_expired_settlement');

            return;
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

        $this->notifications->create(
            user: $appointment->user_id,
            type: 'payment_success',
            title: 'Pembayaran berhasil',
            message: 'Booking Anda sudah dibayar dan sedang menunggu konfirmasi expert.',
            actionUrl: route('bookings.show', ['appointment' => $appointment->id], false),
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

    private function markRefunded(Transaction $transaction): void
    {
        $transaction->update(['payment_status' => PaymentStatus::Refunded]);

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
}
