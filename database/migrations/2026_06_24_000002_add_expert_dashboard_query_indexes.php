<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->index(
                ['expert_id', 'status', 'appointment_date'],
                'appointments_expert_status_date_index',
            );
        });

        Schema::table('transactions', function (Blueprint $table): void {
            $table->index(
                ['expert_id', 'payment_status', 'paid_at'],
                'transactions_expert_payment_paid_at_index',
            );
            $table->index(
                ['expert_id', 'payment_status', 'payout_status'],
                'transactions_expert_payment_payout_index',
            );
        });

        Schema::table('appointment_reschedule_requests', function (Blueprint $table): void {
            $table->index(
                ['status', 'waiting_on', 'created_at'],
                'reschedule_status_waiting_created_index',
            );
        });
    }

    public function down(): void
    {
        Schema::table('appointment_reschedule_requests', function (Blueprint $table): void {
            $table->dropIndex('reschedule_status_waiting_created_index');
        });

        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropIndex('transactions_expert_payment_paid_at_index');
            $table->dropIndex('transactions_expert_payment_payout_index');
        });

        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropIndex('appointments_expert_status_date_index');
        });
    }
};
