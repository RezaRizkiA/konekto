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
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 100)->unique()->after('name');
            $table->string('phone', 20)->nullable()->after('password');
            $table->string('avatar', 255)->nullable()->after('phone');
            $table->enum('gender', ['male', 'female', 'other'])->nullable()->after('avatar');
            $table->text('address')->nullable()->after('gender');
            $table->boolean('calendar_connected')->default(false)->after('address');
            $table->string('timezone', 50)->default('Asia/Jakarta')->after('calendar_connected');
            $table->enum('status', ['active', 'inactive', 'suspended', 'banned'])->default('active')->after('timezone');
            $table->timestamp('inactive_at')->nullable()->after('status');
            $table->timestamp('suspended_at')->nullable()->after('inactive_at');
            $table->text('suspension_reason')->nullable()->after('suspended_at');
            $table->timestamp('banned_at')->nullable()->after('suspension_reason');
            $table->text('banned_reason')->nullable()->after('banned_at');
            $table->timestamp('last_login_at')->nullable()->after('banned_reason');
            $table->softDeletes();

            // Indexes
            $table->index('username');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['username']);
            $table->dropSoftDeletes();
            $table->dropColumn([
                'username', 'phone', 'avatar', 'gender', 'address',
                'calendar_connected', 'timezone', 'status', 'inactive_at', 'suspended_at',
                'suspension_reason', 'banned_at', 'banned_reason', 'last_login_at',
            ]);
        });
    }
};
