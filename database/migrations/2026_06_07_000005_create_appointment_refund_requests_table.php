<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_refund_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('support_case_id')->nullable()->constrained('appointment_support_cases')->nullOnDelete();
            $table->foreignId('requested_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('amount', 12, 2)->nullable();
            $table->text('reason');
            $table->string('status')->default('open');
            $table->string('waiting_on')->nullable()->index();
            $table->foreignId('decided_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->string('refund_key')->nullable();
            $table->string('gateway_refund_id')->nullable();
            $table->string('gateway_status')->nullable();
            $table->json('gateway_response')->nullable();
            $table->text('gateway_error')->nullable();
            $table->timestamp('gateway_processed_at')->nullable();
            $table->timestamp('bank_confirmed_at')->nullable();
            $table->timestamps();

            $table->index(['appointment_id', 'status']);
            $table->index('refund_key');
            $table->index(['status', 'gateway_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_refund_requests');
    }
};