<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointment_support_cases', function (Blueprint $table): void {
            $table->string('category')->nullable()->after('type')->index();
        });
    }

    public function down(): void
    {
        Schema::table('appointment_support_cases', function (Blueprint $table): void {
            $table->dropIndex(['category']);
            $table->dropColumn('category');
        });
    }
};
