<?php

namespace Tests\Feature;

use App\Models\AdmissionCase;
use App\Models\Application;
use App\Models\Program;
use App\Models\Setting;
use App\Services\AdmissionEligibilityService;
use App\Services\AdmissionSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\SeedsRoles;
use Tests\TestCase;

class AdmissionSettingsTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    public function test_admin_can_save_policy_disable_intake_and_preserve_existing_case(): void
    {
        $this->seedRoles();
        $admin = $this->makeUserWithRole('admin', ['status' => 'active']);
        $program = Program::factory()->create();
        Setting::set('current_school_year', '2026-2027');
        Setting::set('current_semester', '2nd');
        config(['admission.intake_enabled' => false, 'admission.policies' => []]);
        $this->assertFalse(app(AdmissionSettings::class)->enabled());
        $this->actingAs($admin)->get(route('admin.settings.academic'))->assertOk()->assertSee('Save examination settings');
        $data = ['intent' => 'save', 'school_year' => '2026-2027', 'semester' => '2', 'program_ids' => [(string) $program->id],
            'distinct_verifier' => '1', 'access_minutes' => '60', 'session_minutes' => '30', 'enabled' => '1'];
        $this->put(route('admin.settings.examination.update'), $data)->assertSessionHasNoErrors()->assertRedirect(route('admin.settings.academic'));
        $this->assertTrue(app(AdmissionSettings::class)->enabled());
        $policy = app(AdmissionEligibilityService::class)->policyFor('2026-2027', 2, $program->id, 'new_student');
        $this->assertSame([$program->id], $policy['program_ids']);
        $this->assertTrue($policy['distinct_verifier']);
        $this->assertSame(60, $policy['access_minutes']);
        $application = Application::create(['reference_no' => 'SETTINGS-CASE', 'program_id' => $program->id,
            'first_name' => 'Settings', 'last_name' => 'Applicant', 'email' => 'settings@example.test',
            'academic_status' => 'new_student', 'status' => 'under_review']);
        $case = AdmissionCase::create(['application_id' => $application->id, 'program_id' => $program->id,
            'school_year' => '2026-2027', 'semester' => 2, 'classification' => 'new_student', 'policy_key' => $policy['key'],
            'policy_version' => $policy['version'], 'policy_snapshot' => $policy]);
        $this->put(route('admin.settings.examination.update'), array_replace($data, ['distinct_verifier' => '0']))->assertSessionHasNoErrors();
        $updated = app(AdmissionEligibilityService::class)->policyFor('2026-2027', 2, $program->id, 'new_student');
        $this->assertFalse($updated['distinct_verifier']);
        $this->assertNotSame($policy['version'], $updated['version']);
        // MySQL JSON normalizes object keys; values, types and list order remain exact.
        $storedPolicy = $case->fresh()->policy_snapshot;
        ksort($policy);
        ksort($storedPolicy);
        $this->assertSame($policy, $storedPolicy);
        config(['admission.intake_enabled' => true]);
        $this->put(route('admin.settings.examination.update'), ['intent' => 'disable'])->assertSessionHasNoErrors();
        $this->assertFalse(app(AdmissionSettings::class)->enabled());
        $this->assertSame($updated, app(AdmissionEligibilityService::class)->policyFor('2026-2027', 2, $program->id, 'new_student'));
        $storedPolicy = $case->fresh()->policy_snapshot;
        ksort($policy);
        ksort($storedPolicy);
        $this->assertSame($policy, $storedPolicy);
        $this->assertDatabaseCount('audit_logs', 3);
        $this->assertDatabaseCount('student_profiles', 0);
    }

    public function test_settings_reject_unauthorized_incomplete_and_stale_policy_updates(): void
    {
        $this->seedRoles();
        Setting::set('current_school_year', '2026-2027');
        Setting::set('current_semester', '2nd');
        $program = Program::factory()->create();
        $data = ['intent' => 'save', 'school_year' => '2026-2027', 'semester' => 2, 'program_ids' => [$program->id],
            'distinct_verifier' => false, 'access_minutes' => 60, 'session_minutes' => 30, 'enabled' => true];
        foreach (['registrar', 'cashier'] as $role) {
            $this->actingAs($this->makeUserWithRole($role, ['status' => 'active']))
                ->putJson(route('admin.settings.examination.update'), $data)->assertForbidden();
        }
        $this->actingAs($this->makeUserWithRole('admin', ['status' => 'active']));
        foreach ([['program_ids' => []], ['program_ids' => [999999]], ['access_minutes' => 0],
            ['distinct_verifier' => null], ['semester' => 1], ['school_year' => '2027-2028']] as $invalid) {
            $this->putJson(route('admin.settings.examination.update'), array_replace($data, $invalid))->assertUnprocessable();
        }
        $this->assertDatabaseMissing('settings', ['key' => 'admission_examination']);
    }

    public function test_intake_cannot_be_enabled_with_uncovered_public_programs(): void
    {
        $this->seedRoles();
        Setting::set('current_school_year', '2026-2027');
        Setting::set('current_semester', '2nd');
        $covered = Program::factory()->create();
        $missing = Program::factory()->create();
        $this->actingAs($this->makeUserWithRole('admin', ['status' => 'active']))
            ->putJson(route('admin.settings.examination.update'), ['intent' => 'save', 'school_year' => '2026-2027',
                'semester' => 2, 'program_ids' => [$covered->id], 'distinct_verifier' => false,
                'access_minutes' => 60, 'session_minutes' => 30, 'enabled' => true])
            ->assertUnprocessable()->assertJsonValidationErrors('program_ids')->assertSee($missing->name);
        $this->assertDatabaseMissing('settings', ['key' => 'admission_examination']);
    }
}
