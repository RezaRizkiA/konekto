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
        Schema::create('platform_fees', function (Blueprint $table) {
            $table->id();
            $table->enum('fee_type', ['percentage', 'fixed', 'tiered'])->default('percentage');
            $table->decimal('fee_value', 5, 2);
            $table->enum('applies_to', ['all', 'b2c', 'b2b'])->default('all');
            $table->decimal('min_transaction_amount', 12, 2)->nullable();
            $table->decimal('max_transaction_amount', 12, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('effective_from');
            $table->timestamp('effective_until')->nullable();
            $table->timestamps();

            $table->index('is_active');
            $table->index('effective_from');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('platform_fees');
    }
};
