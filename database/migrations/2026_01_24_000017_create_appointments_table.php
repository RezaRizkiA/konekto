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
            $table->foreignId('client_id')->nullable()->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade')->comment('User who booked');
            $table->foreignId('expert_id')->constrained()->onDelete('cascade');
            $table->foreignId('skill_id')->constrained()->onDelete('cascade');
            $table->enum('type', ['consultation', 'mentoring', 'training', 'workshop'])->default('consultation');
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->date('appointment_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->integer('duration_minutes');
            
            // Appointment status workflow
            $table->enum('status', [
                'pending_internal_approval',
                'pending_expert',
                'confirmed',
                'in_progress',
                'completed',
                'cancelled',
                'rejected'
            ])->default('pending_internal_approval');
            
            // Internal approval
            $table->enum('internal_approve_status', ['not_required', 'pending', 'approved', 'rejected'])->default('not_required');
            $table->foreignId('internal_approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('internal_approved_at')->nullable();
            $table->text('internal_rejection_reason')->nullable();
            
            // Expert approval
            $table->enum('expert_approve_status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->timestamp('expert_responded_at')->nullable();
            $table->text('expert_rejection_reason')->nullable();
            
            $table->text('notes')->nullable();
            $table->string('meeting_link', 255)->nullable();
            $table->enum('meeting_platform', ['zoom', 'google_meet', 'microsoft_teams', 'other'])->nullable();
            
            // Pricing
            $table->decimal('price', 10, 2);
            $table->string('currency', 3)->default('IDR');
            
            // Cancellation
            $table->foreignId('cancelled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            // Indexes
            $table->index('client_id');
            $table->index('user_id');
            $table->index('expert_id');
            $table->index('status');
            $table->index('appointment_date');
            $table->index(['client_id', 'status']);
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
