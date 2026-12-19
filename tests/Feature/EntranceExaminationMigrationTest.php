<?php

namespace Tests\Feature;

use App\Models\Appointment;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EntranceExaminationMigrationTest extends TestCase
{
    public function test_existing_appointment_and_payment_rows_survive_additive_upgrade(): void
    {
        $this->assertSame('dtc_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->beforeApplicationDestroyed(function () {
            $this->artisan('migrate:fresh')->assertExitCode(0);
            RefreshDatabaseState::$migrated = false;
        });
        $migration = require database_path('migrations/2026_12_07_000001_create_admission_examination_workflow.php');
        $migration->down();
        $appointment = Appointment::factory()->create(['status' => 'completed']);
        $enrollment = \App\Models\Enrollment::factory()->create(['user_id' => $appointment->user_id]);
        $payment = \App\Models\Payment::factory()->create(['enrollment_id' => $enrollment->id, 'status' => 'verified']);
        $before = [$appointment->fresh()->getRawOriginal(), $payment->fresh()->getRawOriginal()];
        $migration->up();
        $this->assertSame($before, [$appointment->fresh()->getRawOriginal(), $payment->fresh()->getRawOriginal()]);
        $this->assertDatabaseCount('admission_cases', 0);
        $this->assertDatabaseCount('entrance_examination_bookings', 0);
    }
}
