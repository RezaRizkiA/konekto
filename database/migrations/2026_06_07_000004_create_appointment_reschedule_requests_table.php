<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_reschedule_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('support_case_id')->nullable()->constrained('appointment_support_cases')->nullOnDelete();
            $table->foreignId('requested_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('requested_by_role')->default('user');
            $table->date('old_appointment_date');
            $table->time('old_start_time');
            $table->time('old_end_time');
            $table->date('requested_appointment_date')->nullable();
            $table->time('requested_start_time')->nullable();
            $table->time('requested_end_time')->nullable();
            $table->text('reason');
            $table->string('status')->default('open');
            $table->string('waiting_on')->nullable()->index();
            $table->foreignId('decided_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->text('system_reason')->nullable();
            $table->timestamps();

            $table->index(['appointment_id', 'status']);
            $table->index(['status', 'waiting_on', 'created_at'], 'reschedule_status_waiting_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_reschedule_requests');
    }
};