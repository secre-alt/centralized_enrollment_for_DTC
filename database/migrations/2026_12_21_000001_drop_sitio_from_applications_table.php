<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Removes the unused applications.sitio column added by the withdrawn sitio/purok field.
    // Guarded so databases that never had the column are unaffected.
    public function up(): void
    {
        if (Schema::hasColumn('applications', 'sitio')) {
            Schema::table('applications', function (Blueprint $table) {
                $table->dropColumn('sitio');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('applications', 'sitio')) {
            Schema::table('applications', function (Blueprint $table) {
                $table->string('sitio')->nullable()->after('barangay');
            });
        }
    }
};
