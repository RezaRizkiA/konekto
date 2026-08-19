<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('expert_id')->nullable()->constrained()->nullOnDelete();

            // Amount breakdown
            $table->decimal('amount', 10, 2);
            $table->decimal('platform_fee_percentage', 5, 2)->default(0);
            $table->decimal('platform_fee_amount', 10, 2)->default(0);
            $table->decimal('payment_gateway_fee', 10, 2)->default(0);
            $table->decimal('expert_earning', 10, 2);
            $table->string('currency', 3)->default('IDR');

            // Payment
            $table->enum('payment_method', ['credit_card', 'bank_transfer', 'ewallet', 'qris', 'balance'])->nullable();
            $table->enum('payment_status', ['pending', 'paid', 'failed', 'refunded', 'cancelled', 'expired'])->default('pending');
            $table->boolean('deducted_from_balance')->default(false);
            $table->string('payment_gateway', 50)->nullable();
            $table->string('payment_gateway_ref', 255)->nullable();
            $table->string('payment_gateway_order_id', 255)->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->text('payment_url')->nullable();

            // Payout to expert
            $table->enum('payout_status', ['pending', 'processing', 'completed', 'failed'])->default('pending');
            $table->unsignedBigInteger('payout_id')->nullable();
            $table->timestamp('payout_scheduled_at')->nullable();
            $table->timestamp('payout_completed_at')->nullable();

            // Refund
            $table->decimal('refund_amount', 10, 2)->nullable();
            $table->text('refund_reason')->nullable();
            $table->timestamp('refunded_at')->nullable();

            $table->json('metadata')->nullable();
            $table->timestamps();

            // Indexes
            $table->index('appointment_id');
            $table->index('payment_status');
            $table->index('payout_status');
            $table->index(['expert_id', 'payment_status', 'paid_at'], 'transactions_expert_payment_paid_at_index');
            $table->index(['expert_id', 'payment_status', 'payout_status'], 'transactions_expert_payment_payout_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
