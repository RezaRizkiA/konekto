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
        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expert_id')->constrained()->onDelete('cascade');
            $table->foreignId('bank_account_id')->constrained('expert_bank_accounts')->onDelete('cascade');
            $table->json('transaction_ids')->nullable();
            $table->integer('total_transactions')->default(0);
            $table->decimal('gross_amount', 12, 2);
            $table->decimal('platform_fee_amount', 12, 2)->default(0);
            $table->decimal('payment_gateway_fee', 12, 2)->default(0);
            $table->decimal('net_amount', 12, 2);
            $table->enum('payout_method', ['bank_transfer', 'ewallet'])->default('bank_transfer');
            $table->enum('payout_status', ['pending', 'processing', 'completed', 'failed'])->default('pending');
            $table->string('payout_gateway', 50)->nullable();
            $table->string('payout_gateway_ref', 255)->nullable();
            $table->text('payout_receipt_url')->nullable();
            $table->text('admin_note')->nullable();
            $table->foreignId('processed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->text('failed_reason')->nullable();
            $table->timestamps();

            $table->index('expert_id');
            $table->index('payout_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payouts');
    }
};
