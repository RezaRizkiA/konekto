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
        Schema::create('consultation_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expert_id')->constrained()->onDelete('cascade');
            $table->string('key', 50)->comment('basic, standard, premium, or custom');
            $table->string('name', 100);
            $table->string('subtitle', 255)->comment('Untuk masalah ringan / pertanyaan spesifik')->nullable();
            $table->text('description')->nullable();
            $table->string('difficulty_level', 50)->default('basic');
            $table->integer('duration_minutes');
            $table->decimal('price', 12, 2);
            $table->json('features')->nullable();
            $table->boolean('is_popular')->default(false);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('expert_id');
            $table->index('difficulty_level');
            $table->index('is_active');
            $table->unique(['expert_id', 'key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('consultation_packages');
    }
};
