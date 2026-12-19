<?php

namespace Tests\Feature;

use App\Models\AdmissionCase;
use App\Models\Application;
use App\Models\EntranceExaminationAttempt;
use App\Models\EntranceExaminationBooking;
use App\Models\EntranceExaminationSession;
use App\Models\OfficeClosure;
use App\Models\Program;
use App\Models\Setting;
use App\Models\User;
use App\Services\AdmissionConfirmationService;
use App\Services\AdmissionDeliveryService;
use App\Services\ApplicantExaminationAccessService;
use App\Services\EntranceExaminationBookingService;
use Database\Seeders\EntranceExaminationPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\SeedsRoles;
use Tests\TestCase;

class EntranceExaminationTrackingTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    private AdmissionCase $case;

    private EntranceExaminationBooking $booking;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->seed(EntranceExaminationPermissionSeeder::class);
        $this->staff = $this->makeUserWithRole('registrar', ['status' => 'active']);
        $program = Program::factory()->create();
        $application = Application::create(['reference_no' => 'APP-TRACKING', 'program_id' => $program->id,
            'first_name' => 'Tracking', 'last_name' => 'Applicant', 'email' => 'tracking@example.test',
            'academic_status' => 'new_student', 'status' => 'under_review']);
        $this->case = AdmissionCase::create(['application_id' => $application->id, 'program_id' => $program->id,
            'school_year' => '2026-2027', 'semester' => 2, 'classification' => 'new_student', 'policy_key' => 'test',
            'policy_version' => '1', 'status' => 'confirmed', 'qualification' => 'pending',
            'policy_snapshot' => ['exam_required' => true, 'access_minutes' => 60, 'session_minutes' => 60]]);
        $session = EntranceExaminationSession::create(['school_year' => '2026-2027', 'semester' => 2,
            'program_id' => $program->id, 'date' => now('Asia/Manila')->addDay()->toDateString(), 'start_time' => '09:00',
            'end_time' => '10:00', 'venue' => 'Private tracking venue', 'instructions' => '<script>private instruction</script>',
            'capacity' => 10, 'status' => 'published', 'created_by' => $this->staff->id]);
        $this->booking = EntranceExaminationBooking::create(['admission_case_id' => $this->case->id,
            'session_id' => $session->id, 'reference' => 'EXAM-TRACKING-PRIVATE', 'status' => 'pending']);
    }

    public function test_manual_lookup_is_limited_and_signed_status_displays_owned_schedule(): void
    {
        $this->lookup()->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertDontSee('Private tracking venue')->assertDontSee('EXAM-TRACKING-PRIVATE')
            ->assertSee('Email my private examination link');
        $this->assertStringContainsString('no-store', $this->lookup()->headers->get('Cache-Control'));
        $this->get($this->signedStatus())->assertOk()->assertSee('Private tracking venue')
            ->assertSee('EXAM-TRACKING-PRIVATE')->assertSee('&lt;script&gt;private instruction&lt;/script&gt;', false)
            ->assertDontSee('<script>private instruction</script>', false)->assertSee('Awaiting Admin / Registrar approval');
    }

    public function test_matching_session_has_direct_tracking_and_renewed_session_loses_access(): void
    {
        $service = app(ApplicantExaminationAccessService::class);
        $token = DB::transaction(fn () => $service->issue($this->case));
        $this->post(route('public.examination.exchange'), ['token' => $token])->assertRedirect();
        $this->lookup()->assertSee('Private tracking venue')->assertSee('Track my examination appointment')
            ->assertDontSee('Email my private examination link');
        DB::transaction(fn () => $service->issue($this->case->fresh()));
        $this->lookup()->assertDontSee('Private tracking venue')->assertSee('Email my private examination link');
        $this->get(route('public.examination.index'))->assertRedirect(route('public.application.status.form'));
    }

    public function test_foreign_session_cannot_show_another_applicants_schedule(): void
    {
        $application = $this->case->application->replicate();
        $application->reference_no = 'FOREIGN-TRACKING';
        $application->email = 'foreign@example.test';
        $application->save();
        $this->withSession(['applicant_examination' => ['case_id' => $this->case->id, 'generation' => 0,
            'email' => $this->case->application->email, 'expires' => now()->addHour()->timestamp]])
            ->post(route('public.application.status'), ['reference_no' => $application->reference_no, 'email' => $application->email])
            ->assertOk()->assertDontSee('Private tracking venue')->assertDontSee('Track my examination appointment');
    }

    public function test_closure_and_past_session_override_attendance_guidance_on_both_pages(): void
    {
        $this->booking->update(['status' => 'confirmed']);
        OfficeClosure::create(['start_date' => $this->booking->session->date, 'end_date' => $this->booking->session->date,
            'title' => 'Testing closure', 'type' => 'office_closure', 'is_confirmed' => true, 'is_active' => true]);
        $this->get($this->signedStatus())->assertSee('Schedule affected by closure')->assertDontSee('Attend at the scheduled time');
        $this->withSession(['applicant_examination' => ['case_id' => $this->case->id, 'generation' => 0,
            'email' => $this->case->application->email, 'expires' => now()->addDays(3)->timestamp]])
            ->get(route('public.examination.index'))->assertSee('Schedule affected by closure')->assertDontSee('Attend at the scheduled time');
        OfficeClosure::query()->update(['is_active' => false]);
        $this->travelTo(now()->addDays(2));
        $this->get($this->signedStatus())->assertSee('Session has ended')->assertDontSee('Attend at the scheduled time');
    }

    public function test_result_privacy_and_terminal_decisions_take_precedence_over_exam_steps(): void
    {
        $this->booking->update(['status' => 'completed']);
        $attempt = EntranceExaminationAttempt::create(['admission_case_id' => $this->case->id, 'booking_id' => $this->booking->id,
            'attempt_number' => 1, 'outcome' => 'failed', 'recorded_at' => now(), 'reason' => 'PRIVATE RESULT NOTES']);
        $this->get($this->signedStatus())->assertSee('Examination attended')->assertDontSee('PRIVATE RESULT NOTES');
        $attempt->update(['verified_at' => now(), 'released_at' => now()]);
        $this->lookup()->assertSee('Examination result available')->assertDontSee('retakes are not available');
        $this->case->application->update(['status' => 'rejected', 'remarks' => 'Contact Registrar about this decision.']);
        $this->get($this->signedStatus())->assertSee('Rejected')->assertSee('Contact Registrar about this decision.')
            ->assertDontSee('Ready to book')->assertDontSee('Email my private examination link');
    }

    public function test_revoked_recovery_queues_nothing_and_obsolete_intent_stops_retrying(): void
    {
        $id = $this->delivery();
        $this->case->update(['qualification' => 'revoked']);
        $data = ['reference' => $this->case->application->reference_no, 'email' => $this->case->application->email];
        $this->post(route('public.examination.request'), $data)->assertRedirect(route('public.application.status.form'))
            ->assertSessionHas('success');
        $this->assertDatabaseCount('admission_deliveries', 1);
        Mail::shouldReceive('send')->never();
        app(AdmissionDeliveryService::class)->send($id);
        $this->assertDatabaseHas('admission_deliveries', ['id' => $id, 'status' => 'obsolete', 'attempts' => 1]);
        $this->artisan('admissions:deliver')->assertExitCode(0);
        $this->assertDatabaseHas('admission_deliveries', ['id' => $id, 'status' => 'obsolete', 'attempts' => 1]);
        $this->lookup()->assertSee('Clearance under review')->assertDontSee('Email my private examination link');
    }

    public function test_approval_notice_is_idempotent_and_does_not_renew_the_applicant_session(): void
    {
        $service = app(EntranceExaminationBookingService::class);
        $key = (string) Str::uuid();
        $service->transition($this->booking->id, $this->staff, 'confirm', 1, $key);
        $service->transition($this->booking->id, $this->staff, 'confirm', 1, $key);
        $this->assertDatabaseCount('admission_deliveries', 1);
        $id = DB::table('admission_deliveries')->value('id');
        Mail::shouldReceive('send')->once()->with('emails.entrance-examination-approved', \Mockery::on(fn ($data) => $data['booking']->id === $this->booking->id), \Mockery::type('Closure'))->andReturn(null);
        app(AdmissionDeliveryService::class)->send($id);
        $this->assertDatabaseHas('admission_deliveries', ['id' => $id, 'kind' => 'booking_approved', 'status' => 'sent']);
        $this->assertSame(0, $this->case->fresh()->access_generation);
        $this->assertNull($this->case->application->fresh()->user_id);
    }

    public function test_transport_retries_are_delayed_bounded_and_require_authorized_staff_retry(): void
    {
        $id = $this->delivery();
        Mail::shouldReceive('send')->times(AdmissionDeliveryService::MAX_ATTEMPTS)->andThrow(new \RuntimeException('SECRET transport details'));
        $service = app(AdmissionDeliveryService::class);
        for ($attempt = 1; $attempt <= AdmissionDeliveryService::MAX_ATTEMPTS; $attempt++) {
            $service->send($id);
            $this->assertDatabaseHas('admission_deliveries', ['id' => $id, 'attempts' => $attempt]);
            $service->send($id);
            $this->assertDatabaseHas('admission_deliveries', ['id' => $id, 'attempts' => $attempt]);
            $this->travel(16)->minutes();
        }
        $this->assertDatabaseHas('admission_deliveries', ['id' => $id, 'status' => 'exhausted', 'failure_code' => 'delivery_unavailable']);
        $cashier = $this->makeUserWithRole('cashier', ['status' => 'active']);
        $this->actingAs($cashier)->post(route('staff.examinations.deliveries.retry', $id))->assertForbidden();
        $this->actingAs($this->staff)->post(route('staff.examinations.deliveries.retry', $id))->assertRedirect();
        $this->assertDatabaseHas('admission_deliveries', ['id' => $id, 'status' => 'pending', 'attempts' => 0]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'admission.delivery_retry']);
        $this->post(route('staff.examinations.deliveries.retry', $id))->assertConflict();
    }

    public function test_verified_non_freshman_approval_requires_staff_evidence_when_intake_is_enabled(): void
    {
        config(['admission.intake_enabled' => true]);
        $application = $this->case->application->replicate();
        $application->reference_no = 'VERIFIED-RETURNING';
        $application->email = 'returning@example.test';
        $application->academic_status = 'returnee';
        $application->save();
        $this->actingAs($this->staff)->post(route('registrar.applications.approve', $application))->assertSessionHasErrors('classification_evidence');
        $this->assertNull($application->fresh()->user_id);
        Mail::fake();
        $this->post(route('registrar.applications.approve', $application), ['classification_evidence' => 'Verified institutional academic record, reference REG-14.'])
            ->assertSessionHasNoErrors();
        $this->assertNotNull($application->fresh()->user_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'admission.classification_verified']);
    }

    public function test_missing_policy_fails_explicitly_and_confirmation_rejects_a_different_classification(): void
    {
        config(['admission.intake_enabled' => true, 'admission.policies' => []]);
        Setting::set('current_school_year', '2026-2027');
        Setting::set('current_semester', '2nd');
        try {
            DB::transaction(fn () => app(AdmissionConfirmationService::class)->snapshot($this->case->application));
            $this->fail('An unresolved policy must not allow intake.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('settings are incomplete', $exception->errors()['admission'][0]);
        }
        $this->case->application->update(['academic_status' => 'returnee']);
        $this->actingAs($this->staff)->postJson(route('staff.examinations.confirm', $this->case->application), [
            'classification' => 'new_student', 'school_year' => '2026-2027', 'semester' => 2,
            'evidence' => 'Must not override recorded classification.', 'operation_key' => (string) Str::uuid(),
        ])->assertUnprocessable()->assertJsonValidationErrors('classification');
    }

    private function lookup()
    {
        return $this->post(route('public.application.status'), ['reference_no' => $this->case->application->reference_no,
            'email' => $this->case->application->email]);
    }

    private function signedStatus(): string
    {
        return URL::temporarySignedRoute('public.application.status.email', now()->addHour(), [
            'application' => $this->case->application_id,
            'email_hash' => hash_hmac('sha256', strtolower(trim($this->case->application->email)), (string) config('app.key')),
        ]);
    }

    private function delivery(): int
    {
        return DB::table('admission_deliveries')->insertGetId(['admission_case_id' => $this->case->id,
            'kind' => 'exam_access', 'intent_key' => 'tracking-recovery', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
    }
}
