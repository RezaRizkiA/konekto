<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_support_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('expert_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('category')->nullable()->index();
            $table->string('status')->default('open');
            $table->text('subject')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('opened_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('resolved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['appointment_id', 'type']);
            $table->index(['user_id', 'status']);
            $table->index(['expert_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_support_cases');
    }
};