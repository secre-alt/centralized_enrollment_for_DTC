<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Program;
use App\Services\AdmissionConfirmationService;
use App\Services\ApplicantActivationService;
use App\Services\EntranceExaminationBookingService;
use App\Services\EntranceExaminationResultService;
use App\Services\EntranceExaminationScheduleService;
use Database\Seeders\EntranceExaminationPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\SeedsRoles;
use Tests\TestCase;

class EntranceExaminationWorkflowTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    public function test_confirmation_booking_attendance_and_draft_pass_do_not_create_an_account(): void
    {
        $this->seedRoles();
        $this->seed(EntranceExaminationPermissionSeeder::class);
        $registrar = $this->makeUserWithRole('registrar', ['status' => 'active']);
        $program = Program::factory()->create();
        config(['admission.intake_enabled' => true, 'admission.policies' => [[
            'key' => 'test-only', 'version' => '1', 'school_year' => '2026-2027', 'semester' => 2,
            'program_ids' => [$program->id], 'exam_required' => true, 'distinct_verifier' => true,
            'access_minutes' => 60, 'session_minutes' => 60,
        ]]]);
        $application = Application::create(['reference_no' => 'APP-EXAM-TEST', 'program_id' => $program->id,
            'first_name' => 'Exam', 'last_name' => 'Applicant', 'email' => 'exam@example.test',
            'academic_status' => 'new_student', 'status' => 'under_review']);
        $case = app(AdmissionConfirmationService::class)->confirm($application->id, $registrar, [
            'school_year' => '2026-2027', 'semester' => 2, 'classification' => 'new_student',
            'evidence' => 'Verified test documents', 'operation_key' => (string) Str::uuid(),
        ]);
        $this->assertNull($application->fresh()->user_id);
        $session = app(EntranceExaminationScheduleService::class)->create($registrar, [
            'school_year' => '2026-2027', 'semester' => 2, 'program_id' => $program->id,
            'date' => now()->addDay()->toDateString(), 'start_time' => '09:00', 'end_time' => '10:00',
            'venue' => 'Test room', 'capacity' => 1, 'status' => 'published', 'operation_key' => (string) Str::uuid(),
        ]);
        $command = ['session_id' => $session->id, 'operation_key' => (string) Str::uuid()];
        $booking = app(EntranceExaminationBookingService::class)->book($case->id, $command);
        $this->assertSame('pending', $booking->status);
        $this->assertSame($booking->id, app(EntranceExaminationBookingService::class)->book($case->id, $command)->id);
        $booking = app(EntranceExaminationBookingService::class)->transition($booking->id, $registrar, 'confirm', 1, (string) Str::uuid());
        $this->travelTo(now()->addDay()->setTime(9, 15));
        $booking = app(EntranceExaminationBookingService::class)->transition($booking->id, $registrar, 'check_in', 2, (string) Str::uuid());
        $booking = app(EntranceExaminationBookingService::class)->transition($booking->id, $registrar, 'complete', 3, (string) Str::uuid());
        $attempt = $booking->attempt()->firstOrFail();
        app(EntranceExaminationResultService::class)->command($attempt->id, $registrar, 'record', [
            'version' => 1, 'outcome' => 'passed', 'reason' => 'Signed examination result', 'operation_key' => (string) Str::uuid(),
        ]);
        $this->assertNull($application->fresh()->user_id);
        $this->assertSame('pending', $case->fresh()->qualification);
        $this->assertDatabaseCount('student_profiles', 0);

        $admin = $this->makeUserWithRole('admin', ['status' => 'active']);
        $attempt = app(EntranceExaminationResultService::class)->command($attempt->id, $admin, 'verify', [
            'version' => 2, 'reason' => 'Verified against official result', 'operation_key' => (string) Str::uuid(),
        ]);
        $this->assertNull($application->fresh()->user_id);
        $release = ['version' => 3, 'reason' => 'Authorized release', 'operation_key' => (string) Str::uuid()];
        app(EntranceExaminationResultService::class)->command($attempt->id, $admin, 'release', $release);
        app(EntranceExaminationResultService::class)->command($attempt->id, $admin, 'release', $release);
        $user = $application->fresh()->user;
        $this->assertSame('pending', $user->status);
        $this->assertTrue($user->hasRole('new_applicant'));
        $this->assertDatabaseCount('student_profiles', 0);
        $this->assertDatabaseCount('admission_deliveries', 3);
        $token = Password::broker('users')->createToken($user);
        $credentials = ['email' => $user->email, 'token' => $token, 'password' => 'Examination!Password927'];
        $activation = app(ApplicantActivationService::class);
        $this->assertSame(Password::PASSWORD_RESET, $activation->activate($case, $credentials));
        $this->assertSame('active', $user->fresh()->status);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertSame(Password::INVALID_USER, $activation->activate($case, $credentials));
        $this->assertDatabaseCount('student_profiles', 0);
    }
}
