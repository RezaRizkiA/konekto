<?php

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->timestamp('payment_expires_at')->nullable()->after('status')->index();
        });

        Schema::table('transactions', function (Blueprint $table): void {
            $table->timestamp('expires_at')->nullable()->after('paid_at')->index();
        });

        $expiryMinutes = (int) config('services.midtrans.payment_expiry_minutes', 15);

        DB::table('appointments')
            ->where('status', AppointmentStatus::PendingPayment->value)
            ->whereNull('payment_expires_at')
            ->orderBy('id')
            ->chunkById(100, function ($appointments) use ($expiryMinutes): void {
                foreach ($appointments as $appointment) {
                    $createdAt = $appointment->created_at !== null
                        ? Carbon::parse($appointment->created_at)
                        : now();

                    DB::table('appointments')
                        ->where('id', $appointment->id)
                        ->update([
                            'payment_expires_at' => $createdAt->copy()->addMinutes($expiryMinutes),
                        ]);
                }
            });

        DB::table('transactions')
            ->where('payment_status', PaymentStatus::Pending->value)
            ->whereNull('expires_at')
            ->orderBy('id')
            ->chunkById(100, function ($transactions) use ($expiryMinutes): void {
                foreach ($transactions as $transaction) {
                    $createdAt = $transaction->created_at !== null
                        ? Carbon::parse($transaction->created_at)
                        : now();

                    DB::table('transactions')
                        ->where('id', $transaction->id)
                        ->update([
                            'expires_at' => $createdAt->copy()->addMinutes($expiryMinutes),
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropColumn('expires_at');
        });

        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropColumn('payment_expires_at');
        });
    }
};
