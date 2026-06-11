<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_session_artifacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('expert_notes')->nullable();
            $table->string('recording_url', 500)->nullable();
            $table->string('transcript_url', 500)->nullable();
            $table->string('ai_notes_status', 30)->nullable()->default(null)->comment('null, processing, ready, failed');
            $table->timestamps();

            $table->index('appointment_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_session_artifacts');
    }
};
