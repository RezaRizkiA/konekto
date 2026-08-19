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

            $table->json('package_snapshot')->nullable();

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

            $table->timestamp('payment_expires_at')->nullable()->index();
            $table->timestamp('expert_payment_notified_at')->nullable();
            $table->timestamp('expert_h24_notified_at')->nullable();
            $table->timestamp('expert_h1_notified_at')->nullable();
            $table->timestamp('user_h15_notified_at')->nullable();
            $table->timestamp('meeting_opened_notified_at')->nullable();
            $table->timestamp('support_escalated_at')->nullable();
            $table->timestamp('post_session_checked_at')->nullable();

            $table->timestamp('expert_responded_at')->nullable();
            $table->text('expert_rejection_reason')->nullable();

            $table->text('notes')->nullable();
            $table->json('pre_consultation_answers')->nullable();

            $table->string('meeting_link', 255)->nullable();
            $table->string('google_calendar_event_id', 255)->nullable();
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
            $table->index(['expert_id', 'status', 'appointment_date'], 'appointments_expert_status_date_index');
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
