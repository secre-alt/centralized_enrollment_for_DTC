<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('timetable_drafts', function (Blueprint $table) {
            $table->foreignId('cohort_origin_id')->nullable()->constrained('timetable_drafts')->restrictOnDelete();
            $table->unique(['cohort_origin_id', 'school_year', 'semester'], 'cohort_term_unique');
        });
        Schema::table('enrollments', function (Blueprint $table) {
            $table->foreignId('original_cohort_id')->nullable()->constrained('timetable_drafts')->restrictOnDelete();
            $table->json('prescribed_subject_ids')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('original_cohort_id');
            $table->dropColumn('prescribed_subject_ids');
        });
        Schema::table('timetable_drafts', function (Blueprint $table) {
            $table->dropForeign(['cohort_origin_id']);
            $table->dropUnique('cohort_term_unique');
            $table->dropColumn('cohort_origin_id');
        });
    }
};
