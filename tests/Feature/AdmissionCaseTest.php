<?php

namespace Tests\Feature;

use App\Models\AdmissionCase;
use App\Models\Application;
use App\Models\Program;
use App\Services\AdmissionEligibilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AdmissionCaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_examination_schema_is_additive_and_keeps_existing_appointment_owner_required(): void
    {
        $this->assertTrue(Schema::hasTable('admission_cases'));
        $this->assertTrue(Schema::hasTable('entrance_examination_bookings'));
        $column = collect(Schema::getColumns('appointments'))->firstWhere('name', 'user_id');
        $this->assertFalse($column['nullable']);
    }

    public function test_disabling_intake_does_not_clear_existing_requirement(): void
    {
        $case = $this->case();
        config(['admission.intake_enabled' => false, 'admission.policies' => []]);
        $this->expectException(ValidationException::class);
        app(AdmissionEligibilityService::class)->assertCaseOperation($case, 'activate');
    }

    public function test_unconfirmed_case_cannot_book(): void
    {
        $case = $this->case(['status' => 'awaiting_confirmation']);
        $this->expectException(ValidationException::class);
        app(AdmissionEligibilityService::class)->assertCaseOperation($case, 'book');
    }

    public function test_a_cleared_label_without_released_verified_result_does_not_allow_activation(): void
    {
        $case = $this->case(['qualification' => 'cleared']);
        $this->expectException(ValidationException::class);
        app(AdmissionEligibilityService::class)->assertCaseOperation($case, 'activate');
    }

    public function test_scope_cannot_be_rewritten_after_case_creation(): void
    {
        $case = $this->case();
        $this->expectException(\LogicException::class);
        $case->update(['semester' => 1]);
    }

    public function test_missing_policy_is_unresolved_even_with_intake_enabled(): void
    {
        config(['admission.intake_enabled' => true, 'admission.policies' => []]);
        $this->expectException(ValidationException::class);
        app(AdmissionEligibilityService::class)->policyFor('2026-2027', 2, 1, 'new_student');
    }

    public function test_populated_history_cannot_be_dropped_by_rollback(): void
    {
        $this->case();
        $migration = require database_path('migrations/2026_12_07_000001_create_admission_examination_workflow.php');
        $this->expectException(\RuntimeException::class);
        $migration->down();
    }

    private function case(array $attributes = []): AdmissionCase
    {
        $application = Application::create(['reference_no' => 'APP-EXAM-'.bin2hex(random_bytes(5)),
            'program_id' => Program::factory()->create()->id, 'first_name' => 'Exam', 'last_name' => 'Applicant',
            'email' => 'exam@example.test', 'academic_status' => 'new_student', 'status' => 'under_review']);

        return AdmissionCase::create($attributes + ['application_id' => $application->id,
            'program_id' => $application->program_id, 'school_year' => '2026-2027', 'semester' => 2,
            'classification' => 'new_student', 'policy_key' => 'test-policy', 'policy_version' => '1',
            'policy_snapshot' => ['exam_required' => true], 'status' => 'confirmed', 'qualification' => 'pending']);
    }
}
