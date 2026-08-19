<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_deliverables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id');
            $table->foreignId('uploaded_by_user_id')->nullable();
            $table->string('disk')->default('local');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->timestamps();

            $table->foreign('appointment_id', 'ad_appointment_fk')
                ->references('id')
                ->on('appointments')
                ->cascadeOnDelete();
            $table->foreign('uploaded_by_user_id', 'ad_uploader_fk')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
            $table->index('appointment_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_deliverables');
    }
};