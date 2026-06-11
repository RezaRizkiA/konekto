<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointment_reschedule_requests', function (Blueprint $table): void {
            $table->string('requested_by_role')->default('user')->after('requested_by_user_id');
            $table->string('waiting_on')->nullable()->after('status')->index();
            $table->text('decision_note')->nullable()->after('decided_by_user_id');
        });

        Schema::table('appointment_refund_requests', function (Blueprint $table): void {
            $table->string('waiting_on')->nullable()->after('status')->index();
            $table->text('decision_note')->nullable()->after('decided_by_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('appointment_reschedule_requests', function (Blueprint $table): void {
            $table->dropIndex(['waiting_on']);
            $table->dropColumn(['requested_by_role', 'waiting_on', 'decision_note']);
        });

        Schema::table('appointment_refund_requests', function (Blueprint $table): void {
            $table->dropIndex(['waiting_on']);
            $table->dropColumn(['waiting_on', 'decision_note']);
        });
    }
};
