<?php

declare(strict_types=1);

namespace App\Actions\Bookings;

use App\Events\RefundRequestUpdated;
use App\Models\AppointmentRefundRequest;
use App\Services\Payments\MidtransRefundApi;
use Illuminate\Support\Facades\DB;
use Throwable;

final readonly class ExecuteApprovedRefundRequestAction
{
    public function __construct(
        private MidtransRefundApi $midtransRefund,
    ) {}

    public function handle(AppointmentRefundRequest $refundRequest): AppointmentRefundRequest
    {
        $refundRequest->loadMissing('transaction', 'supportCase');

        abort_unless(
            in_array($refundRequest->status, ['processing_gateway', 'failed_gateway'], true),
            422,
            'Refund request belum siap diproses gateway.',
        );

        abort_unless($refundRequest->transaction !== null, 422, 'Transaksi refund tidak ditemukan.');

        $refundKey = $refundRequest->refund_key ?: 'refund-'.$refundRequest->id;

        $refundRequest->forceFill([
            'refund_key' => $refundKey,
            'status' => 'processing_gateway',
            'waiting_on' => null,
            'gateway_error' => null,
        ])->save();

        try {
            $response = $this->midtransRefund->refund(
                transaction: $refundRequest->transaction,
                refundKey: $refundKey,
                amount: $refundRequest->amount === null ? null : (float) $refundRequest->amount,
                reason: $refundRequest->reason,
            );
        } catch (Throwable $exception) {
            return $this->markFailed($refundRequest, $exception->getMessage());
        }

        if ((string) ($response['status_code'] ?? '') !== '200') {
            return $this->markFailed($refundRequest, $response['status_message'] ?? 'Refund gateway rejected request.', $response);
        }

        return DB::transaction(function () use ($refundRequest, $response): AppointmentRefundRequest {
            $refundRequest->forceFill([
                'status' => 'processing_gateway',
                'gateway_refund_id' => isset($response['refund_chargeback_id']) ? (string) $response['refund_chargeback_id'] : $refundRequest->gateway_refund_id,
                'gateway_status' => (string) ($response['transaction_status'] ?? 'refund_requested'),
                'gateway_response' => $response,
                'gateway_error' => null,
                'gateway_processed_at' => now(),
            ])->save();

            $refundRequest->transaction?->forceFill([
                'refund_amount' => $refundRequest->amount,
                'refund_reason' => $refundRequest->reason,
            ])->save();

            $refundRequest->supportCase?->forceFill([
                'status' => 'in_review',
            ])->save();

            broadcast(new RefundRequestUpdated($refundRequest, 'gateway_processing'));

            return $refundRequest;
        });
    }

    /**
     * @param  array<string, mixed>|null  $response
     */
    private function markFailed(AppointmentRefundRequest $refundRequest, mixed $message, ?array $response = null): AppointmentRefundRequest
    {
        $refundRequest->forceFill([
            'status' => 'failed_gateway',
            'waiting_on' => 'admin',
            'gateway_status' => $response['status_code'] ?? 'failed',
            'gateway_response' => $response,
            'gateway_error' => (string) $message,
            'gateway_processed_at' => now(),
        ])->save();

        broadcast(new RefundRequestUpdated($refundRequest, 'gateway_failed'));

        return $refundRequest;
    }
}
