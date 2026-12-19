<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // An unverified proof has no collection time; never enable automatic timestamp updates.
        DB::statement('ALTER TABLE payments MODIFY paid_at TIMESTAMP NULL DEFAULT NULL');
    }

    public function down(): void
    {
        // Keep this backward-compatible column: reinstating NOT NULL can invent payment dates.
    }
};
