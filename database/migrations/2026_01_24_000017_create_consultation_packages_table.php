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
            $table->string('tier', 50)->default('basic')->comment('Basic, Standard, Advanced');
            $table->string('name', 100);
            $table->string('subtitle', 255)->comment('Untuk masalah ringan / pertanyaan spesifik')->nullable();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->default(60)->comment('Duration of the consultation in minutes');
            $table->decimal('price', 12, 2);
            $table->json('features')->nullable();
            $table->unsignedInteger('revisions_count')->default(0);
            $table->json('deliverables')->nullable();
            $table->unsignedInteger('follow_up_days')->default(0);
            $table->boolean('is_popular')->default(false);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();

            $table->index('expert_id');
            $table->index('tier');
            $table->index('is_active');
            $table->index(['expert_id', 'tier']);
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
