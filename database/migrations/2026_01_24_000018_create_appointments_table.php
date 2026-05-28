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
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete()
                ->comment('User/customer who booked');

            $table->foreignId('expert_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('skill_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('consultation_package_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->enum('type', ['consultation', 'mentoring', 'training', 'workshop'])
                ->default('consultation');

            $table->string('title', 255);
            $table->text('description')->nullable();

            $table->date('appointment_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedInteger('duration_minutes');

            $table->enum('status', [
                'pending_payment',
                'pending_expert',
                'confirmed',
                'in_progress',
                'completed',
                'cancelled',
                'rejected',
                'expired',
            ])->default('pending_payment');

            $table->enum('expert_approve_status', ['pending', 'approved', 'rejected'])
                ->default('pending');

            $table->timestamp('expert_responded_at')->nullable();
            $table->text('expert_rejection_reason')->nullable();

            $table->text('notes')->nullable();

            $table->string('meeting_link', 255)->nullable();
            $table->enum('meeting_platform', [
                'zoom',
                'google_meet',
                'microsoft_teams',
                'other',
            ])->nullable();

            $table->decimal('price', 12, 2);
            $table->string('currency', 3)->default('IDR');

            $table->foreignId('cancelled_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('cancellation_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            $table->index('user_id');
            $table->index('expert_id');
            $table->index('consultation_package_id');
            $table->index('status');
            $table->index('appointment_date');
            $table->index(['expert_id', 'appointment_date']);
            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
