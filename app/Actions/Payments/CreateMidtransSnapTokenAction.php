<?php

declare(strict_types=1);

namespace App\Actions\Payments;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\Transaction;
use App\Services\Payments\MidtransSnapApi;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class CreateMidtransSnapTokenAction
{
    public function __construct(
        private MidtransSnapApi $midtrans,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(Appointment $appointment): array
    {
        $transaction = DB::transaction(function () use ($appointment): Transaction {
            $lockedAppointment = Appointment::query()
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $lockedAppointment->status !== AppointmentStatus::PendingPayment ||
                $lockedAppointment->payment_expires_at === null ||
                $lockedAppointment->payment_expires_at->isPast()
            ) {
                throw ValidationException::withMessages([
                    'payment' => 'Transaksi ini tidak dapat diproses.',
                ]);
            }

            return $this->resolvePayableTransaction($lockedAppointment);
        }, 3);

        $existingSnap = $this->activeSnapPayload($transaction);

        if ($existingSnap !== null) {
            return $this->responsePayload($transaction, $existingSnap);
        }

        // Generate and store order ID explicitly prior to external API request
        $orderId = $this->midtrans->orderId($transaction);
        $transaction->update([
            'payment_gateway' => 'midtrans',
            'payment_gateway_order_id' => $orderId,
        ]);

        $response = $this->midtrans->createTransaction($transaction);
        $expiresAt = $transaction->expires_at?->format('Y-m-d H:i:s')
            ?? $transaction->appointment?->payment_expires_at?->format('Y-m-d H:i:s');

        $transaction = DB::transaction(function () use ($transaction, $response, $expiresAt, $orderId): Transaction {
            $lockedTransaction = Transaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            $existingSnap = $this->activeSnapPayload($lockedTransaction);

            if ($existingSnap !== null) {
                return $lockedTransaction;
            }

            $lockedTransaction->update([
                'payment_gateway_ref' => $response['token'] ?? $orderId,
                'payment_url' => $response['redirect_url'] ?? null,
                'metadata' => array_merge($lockedTransaction->metadata ?? [], [
                    'order_id' => $orderId,
                    'snap' => [
                        'token' => $response['token'] ?? null,
                        'redirect_url' => $response['redirect_url'] ?? null,
                        'expiresAt' => $expiresAt,
                        'response' => $response,
                    ],
                ]),
            ]);

            return $lockedTransaction->refresh();
        }, 3);

        return $this->responsePayload($transaction, [
            'token' => $transaction->metadata['snap']['token'] ?? $response['token'] ?? null,
            'redirect_url' => $transaction->metadata['snap']['redirect_url'] ?? $response['redirect_url'] ?? null,
            'expiresAt' => $transaction->metadata['snap']['expiresAt'] ?? $expiresAt,
        ]);
    }

    private function resolvePayableTransaction(Appointment $appointment): Transaction
    {
        $transaction = $appointment->transaction()
            ->with(['appointment', 'user'])
            ->first();

        if ($transaction instanceof Transaction && in_array($transaction->payment_status, [
            PaymentStatus::Pending,
            PaymentStatus::Failed,
        ], true)) {
            if ($transaction->expires_at === null) {
                $transaction->update(['expires_at' => $appointment->payment_expires_at]);
                $transaction->refresh();
            }

            if (
                $transaction->payment_status === PaymentStatus::Pending ||
                $this->activeSnapPayload($transaction) !== null
            ) {
                return $transaction;
            }
        }

        if (! $transaction instanceof Transaction || in_array($transaction->payment_status, [
            PaymentStatus::Failed,
            PaymentStatus::Expired,
            PaymentStatus::Cancelled,
        ], true)) {
            return $this->createRetryTransaction($appointment, $transaction);
        }

        throw ValidationException::withMessages([
            'payment' => 'Transaksi ini tidak dapat diproses.',
        ]);
    }

    private function createRetryTransaction(Appointment $appointment, ?Transaction $sourceTransaction): Transaction
    {
        if (! $sourceTransaction instanceof Transaction) {
            throw ValidationException::withMessages([
                'payment' => 'Transaksi tidak ditemukan.',
            ]);
        }

        $metadata = $sourceTransaction->metadata ?? [];
        $metadata['retry_of_transaction_id'] = $sourceTransaction->id;

        return Transaction::query()->create([
            'appointment_id' => $appointment->id,
            'user_id' => $appointment->user_id,
            'expert_id' => $appointment->expert_id,
            'amount' => $sourceTransaction->amount,
            'platform_fee_percentage' => $sourceTransaction->platform_fee_percentage,
            'platform_fee_amount' => $sourceTransaction->platform_fee_amount,
            'payment_gateway_fee' => $sourceTransaction->payment_gateway_fee,
            'expert_earning' => $sourceTransaction->expert_earning,
            'currency' => $sourceTransaction->currency,
            'payment_status' => PaymentStatus::Pending,
            'expires_at' => $appointment->payment_expires_at,
            'metadata' => $metadata,
        ])->load(['appointment', 'user']);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function activeSnapPayload(Transaction $transaction): ?array
    {
        $snap = $transaction->metadata['snap'] ?? null;

        if (
            ! in_array($transaction->payment_status, [
                PaymentStatus::Pending,
                PaymentStatus::Failed,
            ], true) ||
            ! is_array($snap) ||
            empty($snap['token']) ||
            $transaction->expires_at === null ||
            $transaction->expires_at->isPast()
        ) {
            return null;
        }

        return $snap;
    }

    /**
     * @param  array<string, mixed>  $snap
     * @return array<string, mixed>
     */
    private function responsePayload(Transaction $transaction, array $snap): array
    {
        return [
            'transaction' => [
                'id' => $transaction->id,
                'paymentStatus' => $transaction->payment_status->value,
                'amount' => (float) $transaction->amount,
                'formattedAmount' => 'Rp '.number_format((float) $transaction->amount, 0, ',', '.'),
            ],
            'snap' => [
                'token' => $snap['token'] ?? null,
                'redirectUrl' => $snap['redirect_url'] ?? null,
                'expiresAt' => $snap['expiresAt'] ?? null,
            ],
        ];
    }
}
