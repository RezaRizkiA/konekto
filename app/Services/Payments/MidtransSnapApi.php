<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Models\Transaction;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class MidtransSnapApi
{
    /**
     * @return array<string, mixed>
     *
     * @throws RequestException
     */
    public function createTransaction(Transaction $transaction): array
    {
        $serverKey = config('services.midtrans.server_key');
        $notificationUrl = config('services.midtrans.notification_url');

        if (! is_string($serverKey) || $serverKey === '') {
            throw new RuntimeException('Midtrans server key is not configured.');
        }

        $request = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson();

        if (is_string($notificationUrl) && trim($notificationUrl) !== '') {
            $request = $request->withHeader('X-Override-Notification', trim($notificationUrl));
        }

        return $request
            ->post(rtrim((string) config('services.midtrans.snap_base_url'), '/').'/snap/v1/transactions', $this->buildPayload($transaction))
            ->throw()
            ->json();
    }

    /**
     * @return array<string, mixed>
     *
     * @throws RequestException
     */
    public function getTransactionStatus(Transaction $transaction): array
    {
        $serverKey = config('services.midtrans.server_key');

        if (! is_string($serverKey) || $serverKey === '') {
            throw new RuntimeException('Midtrans server key is not configured.');
        }

        return Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->get(rtrim((string) config('services.midtrans.base_url'), '/').'/v2/'.rawurlencode($this->orderId($transaction)).'/status')
            ->throw()
            ->json();
    }

    public function orderId(Transaction $transaction): string
    {
        return 'KONEKTO-'.$transaction->id.'-'.$transaction->appointment_id;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayload(Transaction $transaction): array
    {
        $appointment = $transaction->appointment;
        $user = $transaction->user;

        $payload = [
            'transaction_details' => [
                'order_id' => $this->orderId($transaction),
                'gross_amount' => (int) round((float) $transaction->amount),
            ],
            'customer_details' => [
                'first_name' => $user?->name ?? 'Konekto User',
                'email' => $user?->email,
            ],
            'expiry' => $this->expiryPayload($transaction),
            'item_details' => [
                [
                    'id' => 'appointment-'.$appointment?->id,
                    'price' => (int) round((float) $appointment?->price),
                    'quantity' => 1,
                    'name' => $appointment?->title ?? 'Konekto Consultation',
                ],
            ],
        ];

        $platformFee = (float) $transaction->platform_fee_amount + (float) $transaction->payment_gateway_fee;

        if ($platformFee > 0) {
            $payload['item_details'][] = [
                'id' => 'service-fee',
                'price' => (int) round($platformFee),
                'quantity' => 1,
                'name' => 'Service Fee',
            ];
        }

        return $payload;
    }

    /**
     * @return array{start_time:string,duration:int,unit:string}
     */
    private function expiryPayload(Transaction $transaction): array
    {
        $timezone = (string) config('app.timezone', 'Asia/Jakarta');
        $expiresAt = $transaction->expires_at?->copy()->timezone($timezone);
        $now = now($timezone);

        if ($expiresAt === null || $expiresAt->lessThanOrEqualTo($now)) {
            return [
                'start_time' => $now->format('Y-m-d H:i:s O'),
                'duration' => 1,
                'unit' => 'minute',
            ];
        }

        $durationMinutes = max(1, (int) ceil($now->diffInSeconds($expiresAt) / 60));

        return [
            'start_time' => $now->format('Y-m-d H:i:s O'),
            'duration' => $durationMinutes,
            'unit' => 'minute',
        ];
    }
}
