<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_preparation_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('appointment_id')->constrained(indexName: 'app_prep_docs_app_id_foreign')->cascadeOnDelete();
            $table->foreignId('appointment_preparation_id')->constrained(indexName: 'app_prep_docs_prep_id_foreign')->cascadeOnDelete();
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users', indexName: 'app_prep_docs_user_id_foreign')->nullOnDelete();
            $table->string('disk')->default('local');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size_bytes');
            $table->timestamps();

            $table->index(['appointment_id', 'created_at'], 'app_prep_docs_app_id_created_at_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_preparation_documents');
    }
};
