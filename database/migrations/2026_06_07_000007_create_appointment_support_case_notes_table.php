<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_support_case_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_support_case_id');
            $table->foreignId('author_user_id')->nullable();
            $table->string('visibility')->default('internal');
            $table->text('body');
            $table->timestamps();

            $table->foreign('appointment_support_case_id', 'ascn_case_fk')
                ->references('id')
                ->on('appointment_support_cases')
                ->cascadeOnDelete();
            $table->foreign('author_user_id', 'ascn_author_fk')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
            $table->index(['appointment_support_case_id', 'visibility'], 'ascn_case_visibility_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_support_case_notes');
    }
};