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
            $table->string('current_position', 255)->nullable();
            $table->string('lindkedin_url', 255)->nullable();
            $table->string('portfolio_url', 255)->nullable();
            $table->integer('years_of_experience')->nullable();
            $table->text('bio')->nullable();
            $table->text('detailed_experience')->nullable();

            $table->decimal('hourly_rate', 10, 2)->nullable();
            $table->text('education')->nullable();
            $table->json('certifications')->nullable();
            $table->json('languages')->nullable();

            $table->enum('availability_status', ['available', 'busy', 'offline'])->default('available');
            $table->decimal('rating', 3, 2)->nullable();
            $table->integer('total_appointments')->default(0);
            $table->integer('total_reviews')->default(0);
            $table->enum('status', ['active', 'inactive', 'pending', 'suspended'])->default('pending');
            $table->text('suspension_reason')->nullable();
            
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('availability_status');
            $table->index('is_verified');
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
