<?php

namespace Tests\Feature;

use App\Models\AdmissionCase;
use App\Models\Application;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Program;
use App\Services\AdmissionDeliveryService;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class AdmissionDeliveryRetryMigrationTest extends TestCase
{
    public function test_additive_upgrade_preserves_existing_intents_and_payments_and_selects_due_deliveries(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('dtc_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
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
            'reference_no' => 'UPGRADE-RETRY', 'program_id' => $program->id,
            'first_name' => 'Synthetic', 'last_name' => 'Upgrade', 'email' => 'upgrade@example.test',
            'academic_status' => 'new_student', 'status' => 'under_review',
        ]);
        $case = AdmissionCase::create([
            'application_id' => $application->id, 'program_id' => $program->id,
            'school_year' => '2026-2027', 'semester' => 2, 'classification' => 'new_student',
            'policy_key' => 'upgrade-test', 'policy_version' => '1', 'status' => 'confirmed',
            'qualification' => 'pending', 'policy_snapshot' => ['exam_required' => true],
        ]);
        $payment = Payment::factory()->create([
            'enrollment_id' => Enrollment::factory()->create()->id,
            'status' => 'verified', 'verified_at' => now(), 'receipt_no' => 'UPGRADE-VERIFIED',
        ]);
        $originalPayment = $payment->getRawOriginal();
        $ids = [];
        foreach (['pending', 'failed-due', 'failed-future', 'sending-expired', 'sending-active', 'exhausted', 'sent'] as $key) {
            $status = explode('-', $key)[0];
            $ids[$key] = DB::table('admission_deliveries')->insertGetId([
                'admission_case_id' => $case->id, 'intent_key' => 'upgrade-'.$key, 'kind' => 'exam_access',
                'status' => $status, 'attempts' => $status === 'exhausted' ? AdmissionDeliveryService::MAX_ATTEMPTS : 1,
                'lease_expires_at' => $key === 'sending-active' ? now()->addMinutes(5) : now()->subMinute(),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $before = DB::table('admission_deliveries')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();

        $migration->up();

        $this->assertTrue(Schema::hasColumn('admission_deliveries', 'next_attempt_at'));
        $this->assertTrue(Schema::hasIndex('admission_deliveries', ['status', 'next_attempt_at']));
        $after = DB::table('admission_deliveries')->select(array_keys($before[0]))->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
        $this->assertSame($before, $after);
        $this->assertSame(0, DB::table('admission_deliveries')->whereNotNull('next_attempt_at')->count());
        $this->assertSame($originalPayment, $payment->fresh()->getRawOriginal());

        DB::table('admission_deliveries')->where('id', $ids['failed-due'])->update(['next_attempt_at' => now()->subMinute()]);
        DB::table('admission_deliveries')->where('id', $ids['failed-future'])->update(['next_attempt_at' => now()->addMinutes(5)]);
        $sender = Mockery::mock(AdmissionDeliveryService::class);
        foreach (['pending', 'failed-due', 'sending-expired'] as $key) {
            $sender->shouldReceive('send')->once()->with($ids[$key])->ordered();
        }
        $this->app->instance(AdmissionDeliveryService::class, $sender);
        $this->artisan('admissions:deliver')->assertExitCode(0);
        $this->assertSame($originalPayment, $payment->fresh()->getRawOriginal());
    }
}
