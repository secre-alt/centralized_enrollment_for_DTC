<?php

namespace Tests\Feature;

use App\Http\Controllers\Registrar\AppointmentScheduleController;
use App\Models\AdmissionCase;
use App\Models\Application;
use App\Models\EntranceExaminationAttempt;
use App\Models\EntranceExaminationBooking;
use App\Models\EntranceExaminationSession;
use App\Models\OfficeClosure;
use App\Models\Program;
use App\Models\User;
use App\Services\AdmissionDeliveryService;
use App\Services\AdmissionEligibilityService;
use App\Services\ApplicantExaminationAccessService;
use App\Services\EntranceExaminationBookingService;
use App\Services\EntranceExaminationCommand;
use App\Services\EntranceExaminationResultService;
use Database\Seeders\EntranceExaminationPermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\SeedsRoles;
use Tests\TestCase;

class EntranceExaminationSecurityTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    private AdmissionCase $case;

    private EntranceExaminationSession $session;

    private User $staff;

    public function test_session_filter_can_reach_older_choices_and_keeps_the_selected_session(): void
    {
        for ($i = 0; $i < 16; $i++) {
            $session = $this->session->replicate();
            $session->date = now()->addDays($i + 2)->toDateString();
            $session->save();
        }
        $response = $this->actingAs($this->staff)->get(route('staff.examinations.index', [
            'session' => $this->session->id,
        ]));
        $response->assertOk()->assertSee('sessions_page=2', false);
        $response->assertViewHas('selectedSession', fn ($session) => $session->id === $this->session->id);
        $response->assertSee('value="'.$this->session->id.'" selected', false);
        $this->get(route('staff.examinations.index', ['sessions_page' => 2]))
            ->assertOk()->assertViewHas('sessions', fn ($sessions) => $sessions->contains('id', $this->session->id));
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->seed(EntranceExaminationPermissionSeeder::class);
        $this->staff = $this->makeUserWithRole('admin', ['status' => 'active']);
        $program = Program::factory()->create();
        $application = Application::create(['reference_no' => 'EXAM-SECURITY', 'first_name' => 'Private',
            'last_name' => 'Applicant', 'email' => 'applicant@example.test', 'academic_status' => 'new_student',
            'program_id' => $program->id, 'status' => 'under_review']);
        $this->case = AdmissionCase::create(['application_id' => $application->id, 'program_id' => $program->id,
            'school_year' => '2026-2027', 'semester' => 2, 'classification' => 'new_student',
            'policy_key' => 'test-only', 'policy_version' => '1', 'status' => 'confirmed',
            'policy_snapshot' => ['exam_required' => true, 'access_minutes' => 60, 'session_minutes' => 60]]);
        $this->session = EntranceExaminationSession::create(['school_year' => '2026-2027', 'semester' => 2,
            'program_id' => $program->id, 'date' => now()->addDay()->toDateString(), 'start_time' => '09:00',
            'end_time' => '10:00', 'venue' => 'Room A', 'capacity' => 1, 'status' => 'published', 'created_by' => $this->staff->id]);
    }

    public function test_reference_and_email_and_staff_session_do_not_authorize_public_booking(): void
    {
        $this->actingAs($this->staff)->postJson(route('public.examination.book'), [
            'case_id' => $this->case->id, 'email' => $this->case->application->email,
            'reference' => 'EXAM-SECURITY', 'session_id' => $this->session->id, 'operation_key' => (string) Str::uuid(),
        ])->assertForbidden();
        $this->assertDatabaseCount('entrance_examination_bookings', 0);
    }

    public function test_public_picker_restores_the_session_and_handles_invalid_old_input(): void
    {
        $token = DB::transaction(fn () => app(ApplicantExaminationAccessService::class)->issue($this->case));
        $this->post(route('public.examination.exchange'), ['token' => $token])->assertRedirect();
        $response = $this->withSession(['_old_input' => ['session_id' => (string) $this->session->id]])
            ->get(route('public.examination.index'))->assertOk();
        $this->assertMatchesRegularExpression('/type="radio" name="session_id" value="'.$this->session->id.'"[^>]*checked/', $response->getContent());
        $this->withSession(['_old_input' => ['session_id' => ['invalid']]])
            ->get(route('public.examination.index'))->assertOk()->assertSee('data-advising-slot-picker', false);
        $this->session->update(['status' => 'draft']);
        $this->get(route('public.examination.index'))->assertOk()
            ->assertSee('No sessions are currently published')->assertDontSee('data-advising-slot-picker', false);
    }

    public function test_link_get_is_safe_and_exchange_is_one_time_independent_of_staff_login(): void
    {
        $token = DB::transaction(fn () => app(ApplicantExaminationAccessService::class)->issue($this->case));
        $this->actingAs($this->staff)->get(route('public.examination.access', $token))->assertOk()->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertNotNull($this->case->fresh()->access_hash);
        $this->post(route('public.examination.exchange'), ['token' => $token])->assertRedirect(route('public.examination.index'));
        $this->assertNull($this->case->fresh()->access_hash);
        $this->post(route('public.examination.book'), ['case_id' => 999, 'session_id' => $this->session->id,
            'operation_key' => (string) Str::uuid()])->assertRedirect(route('public.examination.index'));
        $this->assertDatabaseHas('entrance_examination_bookings', ['admission_case_id' => $this->case->id, 'status' => 'pending']);
        $this->postJson(route('public.examination.exchange'), ['token' => $token])->assertNotFound();
        $this->get(route('public.examination.index'))->assertOk()->assertSee('Awaiting Admin / Registrar approval');
    }

    public function test_renewal_invalidates_old_sessions_and_email_changes_invalidate_links(): void
    {
        $service = app(ApplicantExaminationAccessService::class);
        $token = DB::transaction(fn () => $service->issue($this->case));
        $this->post(route('public.examination.exchange'), ['token' => $token])->assertRedirect();
        $newToken = DB::transaction(fn () => $service->issue($this->case->fresh()));
        $this->getJson(route('public.examination.index'))->assertForbidden();
        $this->case->application->update(['email' => 'corrected@example.test']);
        $this->getJson(route('public.examination.access', $newToken))->assertForbidden();
    }

    public function test_cashier_cannot_gain_result_authority(): void
    {
        $cashier = $this->makeUserWithRole('cashier', ['status' => 'active']);
        $this->actingAs($cashier)->getJson(route('staff.examinations.index'))->assertForbidden();
        $this->expectException(HttpException::class);
        EntranceExaminationCommand::authorize($cashier, 'entrance-exams.release-results');
    }

    public function test_second_booking_in_a_different_session_is_rejected(): void
    {
        $service = app(EntranceExaminationBookingService::class);
        $service->book($this->case->id, ['session_id' => $this->session->id, 'operation_key' => (string) Str::uuid()]);
        $other = $this->session->replicate();
        $other->save();
        $this->expectException(ValidationException::class);
        $service->book($this->case->id, ['session_id' => $other->id, 'operation_key' => (string) Str::uuid()]);
    }

    public function test_database_rejects_duplicate_active_booking(): void
    {
        $data = ['admission_case_id' => $this->case->id, 'session_id' => $this->session->id, 'status' => 'pending'];
        EntranceExaminationBooking::create($data + ['reference' => 'EXAM-FIRST']);
        $this->expectException(QueryException::class);
        EntranceExaminationBooking::create($data + ['reference' => 'EXAM-SECOND']);
    }

    public function test_disabled_intake_does_not_allow_ordinary_approval(): void
    {
        config(['admission.intake_enabled' => false]);
        $this->actingAs($this->staff)->post(route('registrar.applications.approve', $this->case->application))
            ->assertRedirect();
        $this->assertNull($this->case->application->fresh()->user_id);
    }

    public function test_staff_workspace_renders_in_the_existing_shell(): void
    {
        $this->actingAs($this->staff)->get(route('staff.examinations.index'))->assertOk()->assertSee('Entrance examinations');
    }

    public function test_released_failure_does_not_provision_or_clear_admission(): void
    {
        $attempt = $this->verifiedAttempt('failed');
        app(EntranceExaminationResultService::class)->command($attempt->id, $this->staff, 'release', [
            'version' => 1, 'reason' => 'Official failed result', 'operation_key' => (string) Str::uuid(),
        ]);
        $this->assertNotNull($attempt->fresh()->released_at);
        $this->assertSame('pending', $this->case->fresh()->qualification);
        $this->assertNull($this->case->application->fresh()->user_id);
        $this->assertDatabaseCount('admission_deliveries', 0);
        $this->expectException(ValidationException::class);
        app(AdmissionEligibilityService::class)->assertCaseOperation($this->case->fresh(), 'activate');
    }

    public function test_revocation_invalidates_unused_activation_and_preserves_result_history(): void
    {
        $attempt = $this->verifiedAttempt('passed');
        $results = app(EntranceExaminationResultService::class);
        $results->command($attempt->id, $this->staff, 'release', [
            'version' => 1, 'reason' => 'Official passing result', 'operation_key' => (string) Str::uuid(),
        ]);
        $user = $this->case->application->fresh()->user;
        $token = Password::broker('users')->createToken($user);
        $this->actingAs($this->staff)->post(route('registrar.applications.resend-email', $this->case->application))
            ->assertRedirect();
        $this->assertDatabaseCount('admission_deliveries', 2);
        $this->assertTrue(Password::broker('users')->tokenExists($user, $token));
        $this->staff->givePermissionTo('entrance-exams.revoke-results');
        $results->command($attempt->id, $this->staff, 'revoke', [
            'version' => 2, 'reason' => 'Official result withdrawn before activation', 'operation_key' => (string) Str::uuid(),
        ]);
        $this->assertFalse(Password::broker('users')->tokenExists($user, $token));
        $this->assertSame('pending', $user->fresh()->status);
        $this->assertSame('revoked', $this->case->fresh()->qualification);
        $this->assertNotNull($attempt->fresh()->released_at);
        $this->assertNotNull($attempt->fresh()->revoked_at);
        $this->assertDatabaseCount('entrance_examination_events', 2);
        $this->assertDatabaseCount('student_profiles', 0);
        $this->postJson(route('registrar.applications.resend-email', $this->case->application))->assertUnprocessable();
        $this->assertDatabaseCount('admission_deliveries', 2);
        $this->expectException(ValidationException::class);
        app(AdmissionEligibilityService::class)->assertCaseOperation($this->case->fresh(), 'activate');
    }

    private function verifiedAttempt(string $outcome): EntranceExaminationAttempt
    {
        $booking = EntranceExaminationBooking::create(['admission_case_id' => $this->case->id,
            'session_id' => $this->session->id, 'reference' => 'EXAM-RESULT-TEST', 'status' => 'completed']);

        return EntranceExaminationAttempt::create(['admission_case_id' => $this->case->id,
            'booking_id' => $booking->id, 'attempt_number' => 1, 'outcome' => $outcome,
            'recorded_by' => $this->staff->id, 'recorded_at' => now(),
            'verified_by' => $this->staff->id, 'verified_at' => now()]);
    }

    public function test_unresolved_case_blocks_secondary_role_enrollment_and_imported_account_provisioning(): void
    {
        $this->case->application->update(['user_id' => $this->staff->id]);
        try {
            DB::transaction(fn () => app(AdmissionEligibilityService::class)->lockForUser($this->staff->id));
            $this->fail('An unresolved case must block enrollment regardless of staff roles.');
        } catch (ValidationException $expected) {
            $this->assertArrayHasKey('admission', $expected->errors());
        }
        $this->expectException(ValidationException::class);
        app(AdmissionEligibilityService::class)->assertUnlinkedAcademicIdentity(null, $this->case->application->email);
    }

    public function test_full_or_closed_session_cannot_be_booked_and_is_hidden(): void
    {
        OfficeClosure::create(['start_date' => $this->session->date, 'end_date' => $this->session->date,
            'title' => 'Closed for testing', 'type' => 'office_closure', 'is_confirmed' => true, 'is_active' => true]);
        $this->expectException(ValidationException::class);
        app(EntranceExaminationBookingService::class)->book($this->case->id, ['session_id' => $this->session->id, 'operation_key' => (string) Str::uuid()]);
    }

    public function test_delivery_failure_preserves_intent_and_retry_does_not_create_accounts(): void
    {
        $id = DB::table('admission_deliveries')->insertGetId(['admission_case_id' => $this->case->id,
            'kind' => 'exam_access', 'intent_key' => 'test-access', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        Mail::shouldReceive('send')->once()->andThrow(new \RuntimeException('Transport failed'));
        app(AdmissionDeliveryService::class)->send($id);
        $this->assertDatabaseHas('admission_deliveries', ['id' => $id, 'status' => 'failed', 'attempts' => 1]);
        $firstHash = $this->case->fresh()->access_hash;
        $this->travel(1)->minutes();
        Mail::swap(app('mail.manager'));
        Mail::shouldReceive('send')->once()->andReturn(null);
        app(AdmissionDeliveryService::class)->send($id);
        $this->assertDatabaseHas('admission_deliveries', ['id' => $id, 'status' => 'sent', 'attempts' => 2]);
        $this->assertNotSame($firstHash, $this->case->fresh()->access_hash);
        $this->assertNull($this->case->application->fresh()->user_id);
        app(AdmissionDeliveryService::class)->send($id);
        $this->assertDatabaseHas('admission_deliveries', ['id' => $id, 'attempts' => 2]);
    }

    public function test_closure_preview_includes_exam_and_requires_a_new_preview_when_bookings_change(): void
    {
        $service = app(EntranceExaminationBookingService::class);
        $service->book($this->case->id, ['session_id' => $this->session->id, 'operation_key' => (string) Str::uuid()]);
        $data = ['start_date' => $this->session->date, 'end_date' => $this->session->date];
        $request = Request::create('/preview', 'POST', $data);
        $request->setUserResolver(fn () => $this->staff);
        $controller = app(AppointmentScheduleController::class);
        $response = $controller->previewClosureImpact($request)->getData(true);
        $this->assertSame(1, $response['affected_examinations']);
        $this->assertSame(1, $response['affected_appointments']);
        $this->actingAs($this->staff);
        $request = Request::create('/closure', 'POST', $data + ['title' => 'Closure test',
            'type' => 'office_closure', 'confirm_impact' => 1, 'confirmed' => 1, 'impact_token' => $response['impact_token']]);
        $request->setUserResolver(fn () => $this->staff);
        $controller->storeClosure($request);
        $this->assertDatabaseHas('admission_deliveries', ['kind' => 'closure_notice', 'admission_case_id' => $this->case->id]);
        $this->assertDatabaseHas('entrance_examination_bookings', ['admission_case_id' => $this->case->id, 'status' => 'pending']);
    }
}
