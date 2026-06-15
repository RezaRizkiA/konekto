<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointment_reschedule_requests', function (Blueprint $table): void {
            $table->timestamp('expires_at')->nullable()->after('waiting_on');
            $table->timestamp('expired_at')->nullable()->after('expires_at');
            $table->text('system_reason')->nullable()->after('decision_note');
        });

        Schema::table('appointment_messages', function (Blueprint $table): void {
            $table->string('type')->default('user')->after('user_id');
            $table->json('metadata')->nullable()->after('body');
            $table->foreignId('user_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('appointment_messages', function (Blueprint $table): void {
            $table->dropColumn(['type', 'metadata']);
            $table->foreignId('user_id')->nullable(false)->change();
        });

        Schema::table('appointment_reschedule_requests', function (Blueprint $table): void {
            $table->dropColumn(['expires_at', 'expired_at', 'system_reason']);
        });
    }
};
