<?php

declare(strict_types=1);

namespace App\Actions\Payments;

use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\Transaction;
use App\Services\Payments\MidtransSnapApi;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class SyncMidtransTransactionStatusAction
{
    public function __construct(
        private MidtransSnapApi $midtrans,
        private HandleMidtransNotificationAction $handler,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(Appointment $appointment): array
    {
        $transaction = $appointment->transaction()
            ->first();

        if (! $transaction instanceof Transaction) {
            throw ValidationException::withMessages([
                'payment' => 'Transaksi tidak ditemukan.',
            ]);
        }

        if (in_array($transaction->payment_status, [
            PaymentStatus::Pending,
            PaymentStatus::Failed,
        ], true)) {
            $payload = $this->midtrans->getTransactionStatus($transaction);

            DB::transaction(function () use ($transaction, $payload): void {
                $lockedTx = Transaction::query()
                    ->whereKey($transaction->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedTx->appointment_id !== null) {
                    $lockedAppt = Appointment::query()
                        ->whereKey($lockedTx->appointment_id)
                        ->lockForUpdate()
                        ->first();
                    $lockedTx->setRelation('appointment', $lockedAppt);
                }

                $this->handler->applyStatusPayload($lockedTx, $payload);
            }, 3);

            $transaction->refresh();
        }

        return [
            'transaction' => [
                'id' => $transaction->id,
                'paymentStatus' => $transaction->payment_status->value,
                'paymentStatusLabel' => $transaction->payment_status->label(),
            ],
            'appointment' => [
                'id' => $appointment->id,
                'status' => $appointment->fresh()->status?->value,
            ],
        ];
    }
}

