<?php

namespace Tests\Feature;

use App\Models\AdmissionCase;
use App\Models\Application;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdmissionRetryMigrationTest extends TestCase
{
    public function test_retry_schedule_upgrade_preserves_existing_delivery_and_verified_payment(): void
    {
        $this->assertSame('dtc_testing', DB::connection()->getPdo()->query('SELECT DATABASE()')->fetchColumn());
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->beforeApplicationDestroyed(function () {
            $this->artisan('migrate:fresh')->assertExitCode(0);
            RefreshDatabaseState::$migrated = false;
        });

        $migration = require database_path('migrations/2026_12_14_000001_add_admission_delivery_retry_schedule.php');
        $migration->down();
        $this->assertFalse(Schema::hasColumn('admission_deliveries', 'next_attempt_at'));
        $program = Program::factory()->create();
        $application = Application::create([
            'reference_no' => 'APP-RETRY-UPGRADE', 'program_id' => $program->id,
            'first_name' => 'Synthetic', 'last_name' => 'Upgrade', 'email' => 'upgrade@example.test',
            'academic_status' => 'new_student', 'status' => 'under_review',
        ]);
        $case = AdmissionCase::create([
            'application_id' => $application->id, 'program_id' => $program->id,
            'school_year' => '2026-2027', 'semester' => 2, 'classification' => 'new_student',
            'policy_key' => 'test', 'policy_version' => '1', 'status' => 'confirmed',
            'qualification' => 'pending', 'policy_snapshot' => ['exam_required' => true],
        ]);
        $id = DB::table('admission_deliveries')->insertGetId([
            'admission_case_id' => $case->id, 'intent_key' => 'synthetic-upgrade',
            'kind' => 'exam_access', 'status' => 'failed', 'attempts' => 2,
            'failure_code' => 'delivery_unavailable', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $payment = Payment::factory()->create([
            'enrollment_id' => Enrollment::factory()->create()->id,
            'status' => 'verified', 'verified_at' => now(),
        ]);
        $deliveryBefore = (array) DB::table('admission_deliveries')->find($id);
        $paymentBefore = $payment->fresh()->getRawOriginal();

        $migration->up();

        $deliveryAfter = (array) DB::table('admission_deliveries')->find($id);
        $this->assertArrayHasKey('next_attempt_at', $deliveryAfter);
        $this->assertNull($deliveryAfter['next_attempt_at']);
        unset($deliveryAfter['next_attempt_at']);
        $this->assertSame($deliveryBefore, $deliveryAfter);
        $this->assertSame($paymentBefore, $payment->fresh()->getRawOriginal());
        $this->assertTrue(Schema::hasIndex('admission_deliveries', ['status', 'next_attempt_at']));
    }
}
