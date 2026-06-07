<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->timestamp('expert_payment_notified_at')->nullable()->after('payment_expires_at');
            $table->timestamp('expert_h24_notified_at')->nullable()->after('expert_payment_notified_at');
            $table->timestamp('expert_h1_notified_at')->nullable()->after('expert_h24_notified_at');
            $table->timestamp('user_h15_notified_at')->nullable()->after('expert_h1_notified_at');
            $table->timestamp('meeting_opened_notified_at')->nullable()->after('user_h15_notified_at');
            $table->timestamp('support_escalated_at')->nullable()->after('meeting_opened_notified_at');
            $table->timestamp('post_session_checked_at')->nullable()->after('support_escalated_at');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropColumn([
                'expert_payment_notified_at',
                'expert_h24_notified_at',
                'expert_h1_notified_at',
                'user_h15_notified_at',
                'meeting_opened_notified_at',
                'support_escalated_at',
                'post_session_checked_at',
            ]);
        });
    }
};
