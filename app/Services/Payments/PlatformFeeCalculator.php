<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Models\PlatformFee;

final class PlatformFeeCalculator
{
    public function calculate(float $amount, string $appliesTo = 'b2c'): float
    {
        return $this->breakdown($amount, $appliesTo)['amount'];
    }

    /**
     * @return array{amount:float,percentage:float}
     */
    public function breakdown(float $amount, string $appliesTo = 'b2c'): array
    {
        $fee = PlatformFee::query()
            ->active()
            ->whereIn('applies_to', ['all', $appliesTo])
            ->where(function ($query) use ($amount): void {
                $query
                    ->whereNull('min_transaction_amount')
                    ->orWhere('min_transaction_amount', '<=', $amount);
            })
            ->where(function ($query) use ($amount): void {
                $query
                    ->whereNull('max_transaction_amount')
                    ->orWhere('max_transaction_amount', '>=', $amount);
            })
            ->orderByDesc('applies_to')
            ->orderByDesc('effective_from')
            ->first();

        if (! $fee instanceof PlatformFee) {
            return [
                'amount' => 0.0,
                'percentage' => 0.0,
            ];
        }

        return [
            'amount' => $fee->calculateFee($amount),
            'percentage' => $fee->fee_type === 'percentage' ? (float) $fee->fee_value : 0.0,
        ];
    }

    /**
     * @return array{base:float,vat_rate:float,vat_amount:float,total:float}
     */
    public function getPaymentGatewayFee(): array
    {
        $baseFeeRecord = PlatformFee::query()
            ->active()
            ->where('applies_to', 'payment_gateway')
            ->orderByDesc('effective_from')
            ->first();

        $vatRateRecord = PlatformFee::query()
            ->active()
            ->where('applies_to', 'payment_gateway_vat')
            ->orderByDesc('effective_from')
            ->first();

        $base = $baseFeeRecord ? (float) $baseFeeRecord->fee_value : 4000.0;
        $vatRate = $vatRateRecord ? (float) $vatRateRecord->fee_value : 11.0;
        $vatAmount = $base * ($vatRate / 100);
        $total = $base + $vatAmount;

        return [
            'base' => $base,
            'vat_rate' => $vatRate,
            'vat_amount' => $vatAmount,
            'total' => $total,
        ];
    }
}
