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
        Schema::create('expert_bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expert_id')->constrained()->onDelete('cascade');
            $table->string('bank_name', 100);
            $table->string('account_number', 50);
            $table->string('account_holder_name', 255);
            $table->string('branch', 100)->nullable();
            $table->boolean('is_verified')->default(false);
            $table->enum('verification_method', ['manual', 'auto'])->nullable();
            $table->timestamp('verification_date')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->index('expert_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expert_bank_accounts');
    }
};
