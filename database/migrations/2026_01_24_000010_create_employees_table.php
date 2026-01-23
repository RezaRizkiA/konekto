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
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade')->comment('User account of employee');
            $table->foreignId('client_id')->constrained()->onDelete('cascade')->comment('Company they work for');
            $table->string('position', 100)->nullable()->comment('owner, manager, staff');
            $table->foreignId('team_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_owner')->default(false);
            $table->enum('status', ['active', 'inactive', 'terminated'])->default('active');
            $table->boolean('can_manage_company')->default(false)->comment('Can edit company profile/settings');
            $table->boolean('can_make_appointment')->default(true)->comment('Can create appointments');
            $table->boolean('can_invite_employees')->default(false)->comment('Can invite new employees');
            $table->boolean('can_approve_appointments')->default(false)->comment('Can approve internal appointment requests');
            $table->boolean('can_view_team_appointments')->default(false)->comment('Can view appointments of team members');
            $table->decimal('appointment_budget_limit', 12, 2)->nullable();
            $table->text('termination_reason')->nullable();
            $table->timestamp('terminated_at')->nullable();
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['user_id', 'client_id']);
            $table->index('client_id');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
