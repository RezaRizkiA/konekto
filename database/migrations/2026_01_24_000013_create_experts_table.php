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
        Schema::create('experts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->onDelete('cascade');
            $table->string('slug', 255)->unique();
            $table->string('profession', 255)->nullable();
            $table->string('linkedin_url', 255)->nullable();
            $table->string('portfolio_url', 255)->nullable();
            $table->string('verification_doc')->nullable();
            $table->integer('years_of_experience')->nullable();
            $table->text('bio')->nullable();

            $table->text('education')->nullable();
            $table->json('certifications')->nullable();
            $table->json('languages')->nullable();

            $table->unsignedInteger('default_session_duration_minutes')->default(60);
            $table->enum('availability_status', ['available', 'busy', 'offline'])->default('available');
            $table->decimal('rating', 3, 2)->default(0);
            $table->unsignedInteger('total_appointments')->default(0);
            $table->unsignedInteger('total_reviews')->default(0);
            $table->enum('status', ['approved', 'rejected', 'pending', 'suspended'])->default('pending');
            $table->text('suspension_reason')->nullable();

            $table->timestamp('approved_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->boolean('is_trusted')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('availability_status');
            $table->index('is_trusted');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('experts');
    }
};
