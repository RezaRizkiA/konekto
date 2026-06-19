<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chatbot_help_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('chatbot_help_category_id')
                ->constrained('chatbot_help_categories')
                ->cascadeOnDelete();
            $table->string('question');
            $table->text('answer');
            $table->json('steps')->nullable();
            $table->string('cta_label')->nullable();
            $table->string('cta_route_name')->nullable();
            $table->json('cta_route_params')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['chatbot_help_category_id', 'is_active', 'sort_order'], 'chatbot_help_questions_category_active_order_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_help_questions');
    }
};
