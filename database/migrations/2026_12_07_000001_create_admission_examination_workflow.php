<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('program_id')->constrained()->restrictOnDelete();
            $table->string('school_year', 20);
            $table->unsignedTinyInteger('semester');
            $table->string('classification', 40);
            $table->string('policy_key', 100);
            $table->string('policy_version', 40);
            $table->json('policy_snapshot');
            $table->string('status', 40)->default('awaiting_confirmation');
            $table->string('qualification', 40)->default('pending');
            $table->text('confirmation_evidence')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->string('access_hash', 64)->nullable()->unique();
            $table->timestamp('access_expires_at')->nullable();
            $table->unsignedInteger('access_generation')->default(0);
            $table->string('access_email')->nullable();
            $table->timestamps();
        });
        Schema::create('entrance_examination_locks', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
        });
        DB::table('entrance_examination_locks')->insert(['id' => 1]);
        Schema::create('entrance_examination_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('school_year', 20);
            $table->unsignedTinyInteger('semester');
            $table->foreignId('program_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('venue');
            $table->text('instructions')->nullable();
            $table->unsignedInteger('capacity');
            $table->string('status', 20)->default('draft');
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['date', 'status']);
        });
        Schema::create('entrance_examination_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_case_id')->constrained()->restrictOnDelete();
            $table->foreignId('session_id')->constrained('entrance_examination_sessions')->restrictOnDelete();
            $table->string('reference', 40)->unique();
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('active_case_id')->nullable()->virtualAs("CASE WHEN status IN ('pending','confirmed','checked_in') THEN admission_case_id ELSE NULL END")->unique();
            $table->timestamps();
            $table->index(['session_id', 'status']);
        });
        Schema::create('entrance_examination_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_case_id')->constrained()->restrictOnDelete();
            $table->foreignId('booking_id')->unique()->constrained('entrance_examination_bookings')->restrictOnDelete();
            $table->unsignedInteger('attempt_number');
            $table->string('outcome', 20)->default('pending');
            foreach (['recorded', 'verified', 'released', 'revoked'] as $action) {
                $table->foreignId($action.'_by')->nullable()->constrained('users')->restrictOnDelete();
                $table->timestamp($action.'_at')->nullable();
            }
            $table->text('reason')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->unique(['admission_case_id', 'attempt_number'], 'exam_case_attempt_unique');
        });
        Schema::create('entrance_examination_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('operation_key')->unique();
            $table->foreignId('admission_case_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('actor_case_id')->nullable()->constrained('admission_cases')->restrictOnDelete();
            $table->string('action', 60);
            $table->string('fingerprint', 64);
            $table->json('before')->nullable();
            $table->json('after');
            $table->text('reason')->nullable();
            $table->timestamp('created_at');
        });
        DB::statement('ALTER TABLE entrance_examination_events ADD CONSTRAINT exam_event_actor_check CHECK ((actor_user_id IS NULL) <> (actor_case_id IS NULL))');
        Schema::create('admission_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_case_id')->constrained()->restrictOnDelete();
            $table->string('intent_key', 150)->unique();
            $table->string('kind', 20);
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('attempts')->default(0);
            $table->uuid('lease')->nullable();
            $table->timestamp('lease_expires_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->string('failure_code', 60)->nullable();
            $table->timestamps();
            $table->index(['status', 'lease_expires_at']);
        });
    }

    public function down(): void
    {
        if (DB::table('admission_cases')->exists() || DB::table('entrance_examination_events')->exists()
            || DB::table('entrance_examination_sessions')->exists()) {
            throw new RuntimeException('Admission examination history must be retained; use a compatible application rollback.');
        }
        foreach (['admission_deliveries', 'entrance_examination_events', 'entrance_examination_attempts', 'entrance_examination_bookings', 'entrance_examination_sessions', 'entrance_examination_locks', 'admission_cases'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
