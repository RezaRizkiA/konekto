<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\PlatformFee;
use Illuminate\Database\Seeder;

final class PlatformFeeSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Payment Gateway Base Fee (Midtrans Rp 4.000)
        PlatformFee::updateOrCreate(
            ['applies_to' => 'payment_gateway'],
            [
                'name' => 'Payment Gateway Base Fee',
                'fee_type' => 'fixed',
                'fee_value' => 4000.00,
                'is_active' => true,
                'effective_from' => now()->subYear(),
            ]
        );

        // 2. Payment Gateway VAT Rate (PPN 11%)
        PlatformFee::updateOrCreate(
            ['applies_to' => 'payment_gateway_vat'],
            [
                'name' => 'Payment Gateway PPN Rate',
                'fee_type' => 'percentage',
                'fee_value' => 11.00,
                'is_active' => true,
                'effective_from' => now()->subYear(),
            ]
        );

        // 3. Platform Fee B2C (Default 0% atau sesuai kebijakan)
        PlatformFee::updateOrCreate(
            ['applies_to' => 'b2c'],
            [
                'name' => 'Platform Service Fee B2C',
                'fee_type' => 'percentage',
                'fee_value' => 0.00,
                'is_active' => true,
                'effective_from' => now()->subYear(),
            ]
        );
    }
}
