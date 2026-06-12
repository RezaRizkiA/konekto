<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointment_refund_requests', function (Blueprint $table): void {
            $table->string('refund_key')->nullable()->after('decision_note');
            $table->string('gateway_refund_id')->nullable()->after('refund_key');
            $table->string('gateway_status')->nullable()->after('gateway_refund_id');
            $table->json('gateway_response')->nullable()->after('gateway_status');
            $table->text('gateway_error')->nullable()->after('gateway_response');
            $table->timestamp('gateway_processed_at')->nullable()->after('gateway_error');
            $table->timestamp('bank_confirmed_at')->nullable()->after('gateway_processed_at');

            $table->index('refund_key');
            $table->index(['status', 'gateway_status']);
        });

        Schema::create('appointment_support_case_notes', function (Blueprint $table): void {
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

        Schema::create('appointment_deliverables', function (Blueprint $table): void {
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
        Schema::dropIfExists('appointment_support_case_notes');

        Schema::table('appointment_refund_requests', function (Blueprint $table): void {
            $table->dropIndex(['refund_key']);
            $table->dropIndex(['status', 'gateway_status']);
            $table->dropColumn([
                'refund_key',
                'gateway_refund_id',
                'gateway_status',
                'gateway_response',
                'gateway_error',
                'gateway_processed_at',
                'bank_confirmed_at',
            ]);
        });
    }
};
