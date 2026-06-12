<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Models\Transaction;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final readonly class MidtransRefundApi
{
    public function __construct(
        private MidtransSnapApi $snapApi,
    ) {}

    /**
     * @return array<string, mixed>
     *
     * @throws RequestException
     */
    public function refund(Transaction $transaction, string $refundKey, ?float $amount, ?string $reason): array
    {
        $serverKey = config('services.midtrans.server_key');

        if (! is_string($serverKey) || $serverKey === '') {
            throw new RuntimeException('Midtrans server key is not configured.');
        }

        $payload = [
            'refund_key' => $refundKey,
        ];

        if ($amount !== null) {
            $payload['amount'] = (int) round($amount);
        }

        if (filled($reason)) {
            $payload['reason'] = str((string) $reason)->limit(255, '')->toString();
        }

        return Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->post(
                rtrim((string) config('services.midtrans.base_url'), '/').'/v2/'.
                    rawurlencode($this->snapApi->orderId($transaction)).'/refund',
                $payload,
            )
            ->throw()
            ->json();
    }
}
