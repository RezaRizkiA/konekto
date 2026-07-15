<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('consultation_packages', function (Blueprint $table) {
            $table->foreignId('subcategory_id')
                ->nullable()
                ->after('expert_id')
                ->constrained('sub_categories')
                ->nullOnDelete();
            $table->json('pre_consultation_questions')->nullable()->after('features');
            
            $table->index(['expert_id', 'subcategory_id', 'tier']);
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->json('pre_consultation_answers')->nullable()->after('notes');
        });

        // Task 3: Data Migration Script for existing packages
        DB::table('consultation_packages')->chunkById(100, function ($packages) {
            foreach ($packages as $package) {
                // Find the expert's first active skill and its subcategory
                $skill = DB::table('expert_skills')
                    ->join('skills', 'expert_skills.skill_id', '=', 'skills.id')
                    ->where('expert_skills.expert_id', $package->expert_id)
                    ->where('skills.is_active', true)
                    ->select('skills.sub_category_id')
                    ->first();

                $subCategoryId = $skill ? $skill->sub_category_id : null;

                if ($subCategoryId === null) {
                    // Fallback to any skill (even inactive) if no active skill
                    $anySkill = DB::table('expert_skills')
                        ->join('skills', 'expert_skills.skill_id', '=', 'skills.id')
                        ->where('expert_skills.expert_id', $package->expert_id)
                        ->select('skills.sub_category_id')
                        ->first();
                    $subCategoryId = $anySkill ? $anySkill->sub_category_id : null;
                }

                if ($subCategoryId !== null) {
                    DB::table('consultation_packages')
                        ->where('id', $package->id)
                        ->update(['subcategory_id' => $subCategoryId]);
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn('pre_consultation_answers');
        });

        Schema::table('consultation_packages', function (Blueprint $table) {
            $table->dropForeign(['subcategory_id']);
            $table->dropIndex(['expert_id', 'subcategory_id', 'tier']);
            $table->dropColumn(['subcategory_id', 'pre_consultation_questions']);
        });
    }
};
