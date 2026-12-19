<?php

namespace Tests\Feature;

use App\Models\ClassSchedule;
use App\Models\CourseSubject;
use App\Models\CourseSubjectEquivalency;
use App\Models\Enrollment;
use App\Models\EnrollmentReplacementRequest;
use App\Models\EnrollmentSubjectOffering;
use App\Models\Payment;
use App\Models\Program;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\SeedsRoles;
use Tests\TestCase;

class EnrollmentSubjectReplacementWorkflowTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Setting::set('current_school_year', '2026-2027');
        Setting::set('current_semester', '1st');
    }

    public function test_rejected_paid_load_can_be_recovered_only_before_refund_with_explicit_confirmation(): void
    {
        $registrar = $this->makeUserWithRole('registrar');
        $student = $this->makeUserWithRole('student');
        $subject = CourseSubject::factory()->create(['classification' => 'minor']);
        [$enrollment, $payment] = $this->paidEnrollment($student, $subject->program, $subject);
        $enrollment->update(['status' => 'rejected', 'remarks' => 'The class is full.']);
        $payment->update(['refund_status' => 'pending']);
        $payload = ['affected_subject_ids' => [$subject->id], 'reason' => 'Correct rejection: return the full subject for replacement.', 'recover_rejection' => '1'];
        $url = route('registrar.enrollments.subject-replacement', $enrollment);
        $this->actingAs($registrar)->post($url, $payload)->assertSessionHasErrors('confirm_no_refund');
        $this->assertSame('rejected', $enrollment->fresh()->status);
        $this->post($url, $payload + ['confirm_no_refund' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('pending', $enrollment->fresh()->status);
        $this->assertSame('verified', $payment->fresh()->status);
        $this->assertSame('not_required', $payment->fresh()->refund_status);
        $this->assertSame('The class is full.', $enrollment->fresh()->remarks);
        $this->assertSame(1, $enrollment->payments()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'enrollment.rejection_recovered', 'user_id' => $registrar->id]);
        $this->post($url, $payload + ['confirm_no_refund' => '1'])->assertSessionHasErrors('enrollment');
        $this->assertSame(1, $enrollment->replacementRequests()->count());
        [$refunded, $refundedPayment] = $this->paidEnrollment($student, $subject->program, $subject);
        $refunded->update(['status' => 'rejected']);
        $refundedPayment->update(['refund_status' => 'refunded', 'refunded_at' => now()]);
        $this->post(route('registrar.enrollments.subject-replacement', $refunded), $payload + ['confirm_no_refund' => '1'])->assertSessionHasErrors('enrollment');
        $this->assertSame('rejected', $refunded->fresh()->status);
        $this->assertSame('refunded', $refundedPayment->fresh()->refund_status);
        $this->actingAs($student)->post($url, $payload + ['confirm_no_refund' => '1'])->assertForbidden();
    }

    public function test_student_proposes_paid_rejection_choices_without_changing_payment_until_staff_accepts(): void
    {
        $registrar = $this->makeUserWithRole('registrar');
        $student = $this->makeUserWithRole('student');
        $program = Program::factory()->create();
        $subject = CourseSubject::factory()->for($program)->create(['classification' => 'major']);
        [$enrollment, $payment] = $this->paidEnrollment($student, $program, $subject);
        $enrollment->update(['status' => 'rejected', 'remarks' => 'The selected section is full.']);
        $payment->update(['refund_status' => 'pending']);
        $oldSection = $this->section($subject, 'FULL', 1);
        $newSection = $this->section($subject, 'OPEN', 2, ['day_pattern' => 'TTH']);
        EnrollmentSubjectOffering::create([
            'enrollment_id' => $enrollment->id,
            'curriculum_subject_id' => $subject->id,
            'class_schedule_id' => $oldSection->id,
        ]);

        $this->actingAs($student)->post(route('portal.enrollment.rejected-subjects.save', $enrollment), [
            'affected_subject_ids' => [$subject->id],
            'replacements' => [$subject->id => $newSection->id],
            'reason' => 'The previous section was full and this section is available.',
            'confirm_choices' => '1',
        ])->assertRedirect(route('portal.enrollment.index'));

        $case = $enrollment->replacementRequests()->latest('id')->firstOrFail();
        $this->assertSame('reopen_requested', $case->status);
        $this->assertSame('rejected', $enrollment->fresh()->status);
        $this->assertSame('pending', $payment->fresh()->refund_status);
        $this->assertSame([$subject->id], $enrollment->fresh()->subject_ids);

        $this->get(route('portal.enrollment.payment-info', $enrollment))->assertOk()
            ->assertSee('Paid resubmission awaiting Registrar review.')
            ->assertDontSee('Contact the Cashier to resolve the existing payment');

        $this->actingAs($registrar)->get(route('registrar.enrollments.index', ['review' => $enrollment->id]))
            ->assertOk()
            ->assertViewHas('enrollments', fn ($rows) => $rows->pluck('id')->contains($enrollment->id))
            ->assertViewHas('reviewEnrollment', fn ($review) => $review->id === $enrollment->id)
            ->assertSee('Subject review');
        $this->get(route('registrar.dashboard'))->assertOk()->assertViewHas('pendingEnrollments', 1);

        $this->actingAs($registrar)->post(route('registrar.enrollments.rejected-subject-choices.accept', [$enrollment, $case]), [
            'confirm_no_refund' => '1',
        ])->assertRedirect(route('registrar.enrollments.show', $enrollment));

        $this->assertSame('pending', $enrollment->fresh()->status);
        $this->assertSame([$subject->id], $enrollment->fresh()->subject_ids);
        $this->assertSame($newSection->id, $enrollment->subjectOfferings()->where('curriculum_subject_id', $subject->id)->value('class_schedule_id'));
        $this->assertSame('verified', $payment->fresh()->status);
        $this->assertSame('not_required', $payment->fresh()->refund_status);
        $this->assertSame('submitted', $case->fresh()->status);
    }

    public function test_paid_irregular_resubmission_preserves_receipt_and_supersedes_only_confirmed_unpaid_duplicates(): void
    {
        $student = $this->makeUserWithRole('student');
        $registrar = $this->makeUserWithRole('registrar');
        $subject = CourseSubject::factory()->create(['classification' => 'major', 'units' => 3]);
        $equivalent = CourseSubject::factory()->for($subject->program)->create(['classification' => 'major', 'units' => 3]);
        [$enrollment, $payment] = $this->paidEnrollment($student, $subject->program, $subject);
        $enrollment->update(['status' => 'rejected', 'remarks' => 'The previous section is full.']);
        $payment->update(['refund_status' => 'pending']);
        $paymentBefore = $payment->fresh()->getAttributes();
        $offering = $this->section($equivalent, 'AVAILABLE', 1);
        CourseSubjectEquivalency::create([
            'source_subject_id' => $subject->id, 'equivalent_subject_id' => $equivalent->id,
            'approved_by' => $registrar->id, 'approved_at' => now(),
            'approval_reason' => 'Approved replacement with irregular load treatment.', 'requires_irregular' => true,
        ]);
        $duplicate = Enrollment::factory()->pending()->create([
            'user_id' => $student->id, 'program_id' => $subject->program_id,
            'school_year' => $enrollment->school_year, 'semester' => $enrollment->semester,
            'subject_ids' => [$equivalent->id], 'is_irregular' => true, 'is_paid' => false,
        ]);
        EnrollmentSubjectOffering::create([
            'enrollment_id' => $duplicate->id, 'curriculum_subject_id' => $equivalent->id, 'class_schedule_id' => $offering->id,
        ]);
        $url = route('portal.enrollment.rejected-subjects.save', $enrollment);
        $payload = ['affected_subject_ids' => [$subject->id], 'replacements' => [$subject->id => $offering->id],
            'reason' => 'Use the approved equivalent because the original section is full.', 'confirm_choices' => '1'];
        $this->actingAs($student)->get(route('portal.enrollment.rejected-subjects', $enrollment))
            ->assertOk()->assertViewHas('offerings', fn ($options) => $options[$subject->id]->contains('id', $offering->id));
        $this->post($url, $payload)->assertSessionHasErrors('confirm_supersede');
        $this->assertSame('pending', $duplicate->fresh()->status);
        $this->post($url, $payload + ['confirm_supersede' => '1'])->assertRedirect(route('portal.enrollment.index'));
        $case = $enrollment->replacementRequests()->firstOrFail();
        $this->assertSame('reopen_requested', $case->status);
        $this->assertSame('rejected', $duplicate->fresh()->status);
        $this->assertSame($paymentBefore, $payment->fresh()->getAttributes());
        $this->assertSame(2, Enrollment::where('user_id', $student->id)->count());
        $this->assertSame(1, Payment::where('enrollment_id', $enrollment->id)->count());
        $audit = \App\Models\AuditLog::where('action', 'enrollment.rejected_subject_choices_requested')->latest('id')->firstOrFail();
        $this->assertSame([$duplicate->id], $audit->metadata['superseded_unpaid_enrollment_ids']);
        $this->get(route('portal.dashboard'))->assertOk()
            ->assertViewHas('latestEnrollment', fn ($current) => $current->id === $enrollment->id)
            ->assertSee('Await Registrar Review')->assertDontSee('Contact Cashier for Refund');
        $this->get(route('portal.enrollment.create'))->assertRedirect(route('portal.enrollment.index'));
        $this->post($url, $payload + ['confirm_supersede' => '1'])->assertSessionHasErrors('enrollment');
        $this->assertSame(1, $enrollment->replacementRequests()->count());

        $this->actingAs($registrar)->post(route('registrar.enrollments.rejected-subject-choices.accept', [$enrollment, $case]), [
            'confirm_no_refund' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertTrue($enrollment->fresh()->is_paid);
        $this->assertTrue($enrollment->fresh()->is_irregular);
        $this->assertSame('pending', $enrollment->fresh()->status);
        $this->assertSame([$subject->id], $enrollment->fresh()->subject_ids);
        $this->assertSame($payment->id, $enrollment->fresh()->payment->id);
        $this->assertSame($paymentBefore['receipt_no'], $payment->fresh()->receipt_no);
        $this->actingAs($student)->get(route('portal.dashboard'))->assertOk()
            ->assertViewHas('latestEnrollment', fn ($current) => $current->id === $enrollment->id);
    }

    public function test_invalid_paid_resubmission_rolls_back_superseding_unpaid_request(): void
    {
        $student = $this->makeUserWithRole('student');
        $subject = CourseSubject::factory()->create(['classification' => 'major']);
        [$enrollment, $payment] = $this->paidEnrollment($student, $subject->program, $subject);
        $enrollment->update(['status' => 'rejected']);
        $duplicate = Enrollment::factory()->pending()->create([
            'user_id' => $student->id, 'program_id' => $subject->program_id,
            'school_year' => $enrollment->school_year, 'semester' => $enrollment->semester,
            'subject_ids' => [$subject->id], 'is_paid' => false, 'remarks' => 'Original request note',
        ]);
        $inactive = $this->section($subject, 'CLOSED', 1, ['is_active' => false]);
        $this->actingAs($student)->post(route('portal.enrollment.rejected-subjects.save', $enrollment), [
            'affected_subject_ids' => [$subject->id], 'replacements' => [$subject->id => $inactive->id],
            'reason' => 'Replace the original section with another available section.',
            'confirm_choices' => '1', 'confirm_supersede' => '1',
        ])->assertSessionHasErrors('replacements');
        $this->assertSame('pending', $duplicate->fresh()->status);
        $this->assertSame('Original request note', $duplicate->fresh()->remarks);
        $this->assertSame(0, $enrollment->replacementRequests()->count());
        $this->assertSame('verified', $payment->fresh()->status);
    }

    public function test_paid_rejection_proposal_rejects_unapproved_subject_substitution(): void
    {
        $student = $this->makeUserWithRole('student');
        $program = Program::factory()->create();
        $subject = CourseSubject::factory()->for($program)->create(['classification' => 'major']);
        $otherSubject = CourseSubject::factory()->for($program)->create(['classification' => 'major']);
        [$enrollment] = $this->paidEnrollment($student, $program, $subject);
        $enrollment->update(['status' => 'rejected']);
        $otherSection = $this->section($otherSubject, 'OTHER', 2);

        $this->actingAs($student)->post(route('portal.enrollment.rejected-subjects.save', $enrollment), [
            'affected_subject_ids' => [$subject->id],
            'replacements' => [$subject->id => $otherSection->id],
            'reason' => 'The requested section was full; choose another subject.',
            'confirm_choices' => '1',
        ])->assertSessionHasErrors('replacements');

        $this->assertSame('rejected', $enrollment->fresh()->status);
        $this->assertSame(0, $enrollment->replacementRequests()->count());
    }

    public function test_paid_rejection_proposal_rejects_two_sections_of_the_same_target_subject(): void
    {
        $student = $this->makeUserWithRole('student');
        $registrar = $this->makeUserWithRole('registrar');
        $subject = CourseSubject::factory()->create(['classification' => 'major', 'units' => 3]);
        $other = CourseSubject::factory()->for($subject->program)->create(['classification' => 'major', 'units' => 3]);
        $target = CourseSubject::factory()->for($subject->program)->create(['classification' => 'major', 'units' => 3]);
        [$enrollment, $payment] = $this->paidEnrollment($student, $subject->program, $subject);
        $enrollment->update(['status' => 'rejected', 'subject_ids' => [$subject->id, $other->id]]);
        foreach ([$subject, $other] as $source) {
            CourseSubjectEquivalency::create([
                'source_subject_id' => $source->id, 'equivalent_subject_id' => $target->id,
                'approved_by' => $registrar->id, 'approved_at' => now(),
                'approval_reason' => 'Recorded equivalent for replacement review.', 'requires_irregular' => true,
            ]);
        }
        $first = $this->section($target, 'TARGET-A', 10);
        $second = $this->section($target, 'TARGET-B', 10, ['day_pattern' => 'TTH']);
        $paymentBefore = $payment->fresh()->getAttributes();
        $this->actingAs($student)->post(route('portal.enrollment.rejected-subjects.save', $enrollment), [
            'affected_subject_ids' => [$subject->id, $other->id],
            'replacements' => [$subject->id => $first->id, $other->id => $second->id],
            'reason' => 'Replace unavailable sections with these available sections.',
            'confirm_choices' => '1',
        ])->assertSessionHasErrors(['replacements' => 'The revised load cannot contain the same subject twice.']);
        $this->assertSame(0, $enrollment->replacementRequests()->count());
        $this->assertSame('rejected', $enrollment->fresh()->status);
        $this->assertSame($paymentBefore, $payment->fresh()->getAttributes());
    }

    public function test_paid_resubmission_cannot_supersede_a_request_with_payment_history(): void
    {
        $student = $this->makeUserWithRole('student');
        $subject = CourseSubject::factory()->create(['classification' => 'major']);
        [$enrollment, $payment] = $this->paidEnrollment($student, $subject->program, $subject);
        $enrollment->update(['status' => 'rejected']);
        $duplicate = Enrollment::factory()->pending()->create([
            'user_id' => $student->id, 'program_id' => $subject->program_id,
            'school_year' => $enrollment->school_year, 'semester' => $enrollment->semester,
            'subject_ids' => [$subject->id], 'is_paid' => false,
        ]);
        $pendingPayment = Payment::factory()->create(['enrollment_id' => $duplicate->id, 'status' => 'pending']);
        $offering = $this->section($subject, 'AVAILABLE');
        $this->actingAs($student)->get(route('portal.enrollment.rejected-subjects', $enrollment))->assertNotFound();
        $this->post(route('portal.enrollment.rejected-subjects.save', $enrollment), [
            'affected_subject_ids' => [$subject->id], 'replacements' => [$subject->id => $offering->id],
            'reason' => 'Submit available subjects using the previous verified payment.',
            'confirm_choices' => '1', 'confirm_supersede' => '1',
        ])->assertSessionHasErrors('enrollment');
        $this->assertSame('pending', $duplicate->fresh()->status);
        $this->assertSame('pending', $pendingPayment->fresh()->status);
        $this->assertSame('verified', $payment->fresh()->status);
        $this->assertSame(0, $enrollment->replacementRequests()->count());
    }

    public function test_paid_resubmission_is_scoped_to_owner_term_and_unrefunded_payment(): void
    {
        $student = $this->makeUserWithRole('student');
        $otherStudent = $this->makeUserWithRole('student');
        $subject = CourseSubject::factory()->create(['classification' => 'major']);
        [$enrollment, $payment] = $this->paidEnrollment($student, $subject->program, $subject);
        $enrollment->update(['status' => 'rejected']);
        $this->actingAs($otherStudent)->get(route('portal.enrollment.create'))->assertOk();
        $this->get(route('portal.enrollment.rejected-subjects', $enrollment))->assertForbidden();
        $enrollment->update(['school_year' => '2025-2026']);
        $this->actingAs($student)->get(route('portal.enrollment.create'))->assertOk();
        $enrollment->update(['school_year' => '2026-2027']);
        $payment->update(['refund_status' => 'refunded', 'refunded_at' => now()]);
        $this->get(route('portal.enrollment.create'))->assertOk();
        $this->get(route('portal.enrollment.rejected-subjects', $enrollment))->assertNotFound();
        $this->assertSame('refunded', $payment->fresh()->refund_status);
    }

    public function test_workflow_tests_use_the_isolated_testing_database(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('dtc_testing', DB::selectOne('SELECT DATABASE() AS db_name')->db_name);
    }

    private function paidEnrollment($student, Program $program, CourseSubject $subject): array
    {
        $enrollment = Enrollment::factory()->pending()->create([
            'user_id' => $student->id,
            'program_id' => $program->id,
            'school_year' => '2026-2027',
            'semester' => 1,
            'subject_ids' => [$subject->id],
            'is_paid' => true,
        ]);
        $payment = Payment::factory()->create([
            'enrollment_id' => $enrollment->id,
            'status' => 'verified',
            'refund_status' => 'not_required',
            'amount' => 500,
        ]);

        return [$enrollment, $payment];
    }

    private function section(CourseSubject $subject, string $code, int $capacity = 10, array $overrides = []): ClassSchedule
    {
        return ClassSchedule::create(array_merge([
            'course_subject_id' => $subject->id,
            'section_code' => $code,
            'school_year' => '2026-2027',
            'semester' => 1,
            'capacity' => $capacity,
            'is_active' => true,
            'day_pattern' => 'MWF',
            'time_start' => '08:00:00',
            'time_end' => '09:00:00',
            'room' => 'A101',
            'instructor_name' => 'Instructor',
        ], $overrides));
    }

    private function returnForReplacement($registrar, Enrollment $enrollment, CourseSubject $subject, ?ClassSchedule $unavailable = null): EnrollmentReplacementRequest
    {
        $response = $this->actingAs($registrar)->post(
            route('registrar.enrollments.subject-replacement', $enrollment),
            [
                'affected_subject_ids' => [$subject->id],
                'unavailable_schedule_ids' => $unavailable
                    ? [$subject->id => $unavailable->id]
                    : [],
                'reason' => 'The selected class section is full.',
            ]
        );
        $response->assertRedirect(route('registrar.enrollments.show', $enrollment));

        return EnrollmentReplacementRequest::where('enrollment_id', $enrollment->id)->latest('id')->firstOrFail();
    }

    public function test_same_subject_section_revision_preserves_payment_program_and_regular_status(): void
    {
        $student = $this->makeUserWithRole('student');
        $registrar = $this->makeUserWithRole('registrar');
        $program = Program::factory()->create();
        $subject = CourseSubject::factory()->for($program)->create(['classification' => 'major']);
        [$enrollment, $payment] = $this->paidEnrollment($student, $program, $subject);
        $fullSection = $this->section($subject, 'A', 1);
        $replacementSection = $this->section($subject, 'B', 2, ['day_pattern' => 'TTH']);
        EnrollmentSubjectOffering::create([
            'enrollment_id' => $enrollment->id,
            'curriculum_subject_id' => $subject->id,
            'class_schedule_id' => $fullSection->id,
        ]);

        $case = $this->returnForReplacement($registrar, $enrollment, $subject, $fullSection);
        $this->assertSame('pending', $enrollment->fresh()->status);
        $this->assertSame('verified', $payment->fresh()->status);
        $this->assertSame('not_required', $payment->fresh()->refund_status);

        $this->actingAs($student)
            ->get(route('portal.enrollment.revise', $enrollment))
            ->assertOk()
            ->assertSee('Subject Replacement Required')
            ->assertSee('Registrar marked Section A unavailable.')
            ->assertSee('Section B');

        $this->post(route('portal.enrollment.revise.submit', $enrollment), [
            'confirm_revision' => '1',
            'replacements' => [$case->items->first()->id => $replacementSection->id],
        ])->assertRedirect(route('portal.enrollment.index'));

        $this->assertSame('submitted', $case->fresh()->status);
        $this->assertSame('pending', $enrollment->fresh()->status);
        $this->assertSame($program->id, $enrollment->fresh()->program_id);
        $this->assertFalse($enrollment->fresh()->is_irregular);
        $this->assertSame([$subject->id], $enrollment->fresh()->subject_ids);
        $this->assertSame('verified', $payment->fresh()->status);
        $this->assertSame(1, Payment::where('enrollment_id', $enrollment->id)->count());
        $this->assertSame(1, Enrollment::where('user_id', $student->id)->count());
        $this->assertDatabaseHas('enrollment_subject_offerings', [
            'enrollment_id' => $enrollment->id,
            'curriculum_subject_id' => $subject->id,
            'class_schedule_id' => $replacementSection->id,
        ]);

        $this->actingAs($registrar)
            ->post(route('registrar.enrollments.approve', $enrollment))
            ->assertRedirect(route('registrar.enrollments.index'));
        $this->assertSame('approved', $enrollment->fresh()->status);
        $this->assertSame('approved', $case->fresh()->status);
        $this->assertSame('verified', $payment->fresh()->status);
    }

    public function test_approved_major_equivalency_keeps_degree_program_and_uses_approved_irregular_policy(): void
    {
        $student = $this->makeUserWithRole('student');
        $registrar = $this->makeUserWithRole('registrar');
        $program = Program::factory()->create();
        $hostingProgram = Program::factory()->create();
        $major = CourseSubject::factory()->for($program)->create(['classification' => 'major']);
        $equivalent = CourseSubject::factory()->for($hostingProgram)->create(['classification' => 'major']);
        [$enrollment, $payment] = $this->paidEnrollment($student, $program, $major);
        $offering = $this->section($equivalent, 'CROSS-1');
        CourseSubjectEquivalency::create([
            'source_subject_id' => $major->id,
            'equivalent_subject_id' => $equivalent->id,
            'approved_by' => $registrar->id,
            'approval_reason' => 'Approved cross-program minor equivalency.',
            'requires_irregular' => true,
            'approved_at' => now(),
        ]);

        $case = $this->returnForReplacement($registrar, $enrollment, $major);
        $this->actingAs($student)->post(route('portal.enrollment.revise.submit', $enrollment), [
            'confirm_revision' => '1',
            'replacements' => [$case->items->first()->id => $offering->id],
        ])->assertRedirect(route('portal.enrollment.index'));

        $this->assertSame($program->id, $enrollment->fresh()->program_id);
        $this->assertTrue($enrollment->fresh()->is_irregular);
        $this->assertSame('verified', $payment->fresh()->status);
        $this->assertSame($offering->id, $case->fresh()->items->first()->selected_schedule_id);
    }

    public function test_same_minor_subject_hosted_by_another_program_can_remain_regular_when_policy_says_so(): void
    {
        $student = $this->makeUserWithRole('student');
        $registrar = $this->makeUserWithRole('registrar');
        $program = Program::factory()->create();
        $hostProgram = Program::factory()->create();
        $minor = CourseSubject::factory()->for($program)->create(['classification' => 'minor']);
        [$enrollment] = $this->paidEnrollment($student, $program, $minor);
        $original = $this->section($minor, 'HOME', 1);
        $crossProgramSection = $this->section($minor, 'SHARED', 10, [
            'hosting_program_id' => $hostProgram->id,
            'requires_irregular' => false,
            'day_pattern' => 'TTH',
        ]);
        $occupant = Enrollment::factory()->pending()->create([
            'program_id' => $program->id,
            'school_year' => '2026-2027',
            'semester' => 1,
            'subject_ids' => [$minor->id],
        ]);
        EnrollmentSubjectOffering::create([
            'enrollment_id' => $enrollment->id,
            'curriculum_subject_id' => $minor->id,
            'class_schedule_id' => $original->id,
        ]);
        EnrollmentSubjectOffering::create([
            'enrollment_id' => $occupant->id,
            'curriculum_subject_id' => $minor->id,
            'class_schedule_id' => $original->id,
        ]);
        $case = $this->returnForReplacement($registrar, $enrollment, $minor, $original);

        $this->actingAs($student)
            ->get(route('portal.enrollment.revise', $enrollment))
            ->assertOk()
            ->assertSee($hostProgram->name)
            ->assertSee('Section SHARED');

        $this->post(route('portal.enrollment.revise.submit', $enrollment), [
            'confirm_revision' => '1',
            'replacements' => [$case->items->first()->id => $crossProgramSection->id],
        ])->assertRedirect(route('portal.enrollment.index'));

        $this->assertSame($program->id, $enrollment->fresh()->program_id);
        $this->assertFalse($enrollment->fresh()->is_irregular);
        $this->assertSame($minor->id, $case->fresh()->items->first()->original_subject_id);
        $this->assertSame($crossProgramSection->id, $case->fresh()->items->first()->selected_schedule_id);
    }

    public function test_irregular_status_returns_to_its_baseline_after_a_later_regular_revision(): void
    {
        $student = $this->makeUserWithRole('student');
        $registrar = $this->makeUserWithRole('registrar');
        $program = Program::factory()->create();
        $hostProgram = Program::factory()->create();
        $minor = CourseSubject::factory()->for($program)->create(['classification' => 'minor']);
        [$enrollment] = $this->paidEnrollment($student, $program, $minor);
        $crossProgramSection = $this->section($minor, 'CROSS-IRREGULAR', 5, [
            'hosting_program_id' => $hostProgram->id,
            'requires_irregular' => true,
        ]);
        $homeSection = $this->section($minor, 'HOME-REGULAR', 5, [
            'day_pattern' => 'TTH',
        ]);

        $firstCase = $this->returnForReplacement($registrar, $enrollment, $minor);
        $this->actingAs($student)->post(route('portal.enrollment.revise.submit', $enrollment), [
            'confirm_revision' => '1',
            'replacements' => [$firstCase->items->first()->id => $crossProgramSection->id],
        ])->assertRedirect(route('portal.enrollment.index'));
        $this->assertTrue($enrollment->fresh()->is_irregular);

        $secondCase = $this->returnForReplacement($registrar, $enrollment, $minor, $crossProgramSection);
        $this->assertFalse($secondCase->baseline_is_irregular);
        $this->actingAs($student)->post(route('portal.enrollment.revise.submit', $enrollment), [
            'confirm_revision' => '1',
            'replacements' => [$secondCase->items->first()->id => $homeSection->id],
        ])->assertRedirect(route('portal.enrollment.index'));

        $this->assertFalse($enrollment->fresh()->is_irregular);
        $this->assertSame($program->id, $enrollment->fresh()->program_id);
    }

    public function test_revision_requires_explicit_confirmation_before_any_assignment_changes(): void
    {
        $student = $this->makeUserWithRole('student');
        $registrar = $this->makeUserWithRole('registrar');
        $program = Program::factory()->create();
        $subject = CourseSubject::factory()->for($program)->create(['classification' => 'minor']);
        [$enrollment, $payment] = $this->paidEnrollment($student, $program, $subject);
        $offering = $this->section($subject, 'OPEN', 10);
        $case = $this->returnForReplacement($registrar, $enrollment, $subject);
        $this->actingAs($student)->get(route('portal.enrollment.revise', $enrollment))->assertOk()
            ->assertSee('Review your revised load')->assertSee('confirm_revision')->assertSee('enrollment-revision.js');
        foreach ([null, '0'] as $confirmation) {
            $this->post(route('portal.enrollment.revise.submit', $enrollment), [
                'replacements' => [$case->items->first()->id => $offering->id],
                'confirm_revision' => $confirmation,
            ])->assertSessionHasErrors('confirm_revision');
        }
        $this->assertSame('open', $case->fresh()->status);
        $this->assertSame(0, $enrollment->subjectOfferings()->count());
        $this->assertSame('verified', $payment->fresh()->status);
    }

    public function test_equivalent_replacement_cannot_duplicate_an_unaffected_subject(): void
    {
        $student = $this->makeUserWithRole('student');
        $registrar = $this->makeUserWithRole('registrar');
        $program = Program::factory()->create();
        $subject = CourseSubject::factory()->for($program)->create(['classification' => 'minor']);
        $other = CourseSubject::factory()->for($program)->create(['units' => $subject->units]);
        [$enrollment] = $this->paidEnrollment($student, $program, $subject);
        $enrollment->update(['subject_ids' => [$subject->id, $other->id]]);
        CourseSubjectEquivalency::create([
            'source_subject_id' => $subject->id, 'equivalent_subject_id' => $other->id,
            'approved_by' => $registrar->id, 'approved_at' => now(), 'requires_irregular' => false,
            'approval_reason' => 'Approved directed equivalency.',
        ]);
        $offering = $this->section($other, 'DUPLICATE', 10);
        $case = $this->returnForReplacement($registrar, $enrollment, $subject);
        $this->actingAs($student)->post(route('portal.enrollment.revise.submit', $enrollment), [
            'confirm_revision' => '1', 'replacements' => [$case->items->first()->id => $offering->id],
        ])->assertSessionHasErrors('replacements');
        $this->assertSame('open', $case->fresh()->status);
        $this->assertSame(0, $enrollment->subjectOfferings()->count());
    }

    public function test_multiple_affected_subjects_are_resubmitted_atomically_without_another_payment(): void
    {
        $student = $this->makeUserWithRole('student');
        $registrar = $this->makeUserWithRole('registrar');
        $program = Program::factory()->create();
        $first = CourseSubject::factory()->for($program)->create(['classification' => 'minor']);
        $second = CourseSubject::factory()->for($program)->create(['classification' => 'major']);
        [$enrollment, $payment] = $this->paidEnrollment($student, $program, $first);
        $enrollment->update(['subject_ids' => [$first->id, $second->id]]);
        $firstSection = $this->section($first, 'FIRST', 10);
        $secondSection = $this->section($second, 'SECOND', 10, ['day_pattern' => 'TTH', 'is_active' => false]);
        $this->actingAs($registrar)->post(route('registrar.enrollments.subject-replacement', $enrollment), [
            'affected_subject_ids' => [$first->id, $second->id], 'reason' => 'Both original sections are unavailable.',
        ])->assertSessionHasNoErrors();
        $case = EnrollmentReplacementRequest::where('enrollment_id', $enrollment->id)->latest('id')->firstOrFail();
        $choices = $case->items->mapWithKeys(fn ($item) => [$item->id => $item->original_subject_id === $first->id ? $firstSection->id : $secondSection->id])->all();
        $payload = ['confirm_revision' => '1', 'replacements' => $choices];
        $this->actingAs($student)->post(route('portal.enrollment.revise.submit', $enrollment), $payload)
            ->assertSessionHasErrors('replacements');
        $this->assertSame(0, $enrollment->subjectOfferings()->count());
        $this->assertSame(0, $case->items()->whereNotNull('selected_schedule_id')->count());
        $this->assertSame('open', $case->fresh()->status);
        $secondSection->update(['is_active' => true]);
        $this->post(route('portal.enrollment.revise.submit', $enrollment), $payload)
            ->assertSessionHasNoErrors()->assertRedirect(route('portal.enrollment.index'));
        $this->assertSame(2, $enrollment->subjectOfferings()->count());
        $this->assertSame('submitted', $case->fresh()->status);
        $this->assertSame('verified', $payment->fresh()->status);
        $this->assertSame(1, $enrollment->payments()->count());
        $this->assertSame(1, Enrollment::where('user_id', $student->id)->count());
    }

    public function test_direct_submission_cannot_reselect_the_section_marked_unavailable(): void
    {
        $student = $this->makeUserWithRole('student');
        $registrar = $this->makeUserWithRole('registrar');
        $program = Program::factory()->create();
        $subject = CourseSubject::factory()->for($program)->create(['classification' => 'minor']);
        [$enrollment, $payment] = $this->paidEnrollment($student, $program, $subject);
        $unavailable = $this->section($subject, 'UNAVAILABLE', 10);
        $case = $this->returnForReplacement($registrar, $enrollment, $subject, $unavailable);
        $this->actingAs($student)->post(route('portal.enrollment.revise.submit', $enrollment), [
            'confirm_revision' => '1',
            'replacements' => [$case->items->first()->id => $unavailable->id],
        ])->assertSessionHasErrors('replacements');
        $this->assertSame('open', $case->fresh()->status);
        $this->assertNull($case->items->first()->fresh()->selected_schedule_id);
        $this->assertSame(0, $enrollment->subjectOfferings()->count());
        $this->assertSame('verified', $payment->fresh()->status);
    }

    public function test_revising_another_subject_preserves_irregular_treatment_from_the_final_load(): void
    {
        foreach (['offering', 'equivalency', 'baseline'] as $policy) {
            $student = $this->makeUserWithRole('student');
            $registrar = $this->makeUserWithRole('registrar');
            $program = Program::factory()->create();
            $host = Program::factory()->create();
            $first = CourseSubject::factory()->for($program)->create(['classification' => 'minor']);
            $second = CourseSubject::factory()->for($program)->create(['classification' => 'major']);
            [$enrollment, $payment] = $this->paidEnrollment($student, $program, $first);
            $enrollment->update(['subject_ids' => [$first->id, $second->id], 'is_irregular' => $policy === 'baseline']);
            $offeredSubject = $first;
            if ($policy === 'equivalency') {
                $offeredSubject = CourseSubject::factory()->for($host)->create(['units' => $first->units]);
                CourseSubjectEquivalency::create([
                    'source_subject_id' => $first->id, 'equivalent_subject_id' => $offeredSubject->id,
                    'approved_by' => $registrar->id, 'approved_at' => now(),
                    'approval_reason' => 'Approved equivalent with irregular load treatment.', 'requires_irregular' => true,
                ]);
            }
            $firstSection = $this->section($offeredSubject, 'FIRST', 10, $policy === 'offering'
                ? ['hosting_program_id' => $host->id, 'requires_irregular' => true] : []);
            $home = $this->section($second, 'HOME', 10, ['day_pattern' => 'TTH']);
            $case = $this->returnForReplacement($registrar, $enrollment, $first);
            $this->actingAs($student)->post(route('portal.enrollment.revise.submit', $enrollment), [
                'confirm_revision' => '1',
                'replacements' => [$case->items->first()->id => $firstSection->id],
            ])->assertSessionHasNoErrors()->assertRedirect(route('portal.enrollment.index'));
            $this->assertTrue($enrollment->fresh()->is_irregular);
            $case = $this->returnForReplacement($registrar, $enrollment, $second);
            $this->actingAs($student)->post(route('portal.enrollment.revise.submit', $enrollment), [
                'confirm_revision' => '1',
                'replacements' => [$case->items->first()->id => $home->id],
            ])->assertSessionHasNoErrors()->assertRedirect(route('portal.enrollment.index'));
            $this->assertTrue($enrollment->fresh()->is_irregular);
            $this->assertSame($firstSection->id, $enrollment->subjectOfferings()->where('curriculum_subject_id', $first->id)->value('class_schedule_id'));
            $this->assertSame($program->id, $enrollment->fresh()->program_id);
            $this->assertSame('verified', $payment->fresh()->status);
            $this->assertSame('not_required', $payment->fresh()->refund_status);
        }
    }

    public function test_unassigned_enrollments_from_another_term_do_not_reduce_current_section_capacity(): void
    {
        $student = $this->makeUserWithRole('student');
        $registrar = $this->makeUserWithRole('registrar');
        $program = Program::factory()->create();
        $subject = CourseSubject::factory()->for($program)->create(['classification' => 'minor']);
        [$enrollment] = $this->paidEnrollment($student, $program, $subject);
        $section = $this->section($subject, 'CURRENT', 2);

        Enrollment::factory()->create([
            'program_id' => $program->id,
            'school_year' => '2025-2026',
            'semester' => 1,
            'subject_ids' => [$subject->id],
            'status' => 'approved',
        ]);

        $case = $this->returnForReplacement($registrar, $enrollment, $subject);
        $this->actingAs($student)
            ->get(route('portal.enrollment.revise', $enrollment))
            ->assertOk()
            ->assertSee('Section CURRENT')
            ->assertSee('2 seat(s) available');

        $this->assertSame(2, app(\App\Services\EnrollmentSubjectReplacementService::class)
            ->remainingSeats($section, $enrollment));
        $this->assertFalse(app(\App\Services\EnrollmentSubjectReplacementService::class)
            ->requiresCapacityReconciliation($enrollment, $case->items->first()));
    }

    public function test_unknown_active_section_assignments_are_reconciled_without_counting_them_against_every_section(): void
    {
        $student = $this->makeUserWithRole('student');
        $otherStudent = $this->makeUserWithRole('student');
        $registrar = $this->makeUserWithRole('registrar');
        $program = Program::factory()->create();
        $subject = CourseSubject::factory()->for($program)->create(['classification' => 'minor']);
        [$enrollment] = $this->paidEnrollment($student, $program, $subject);
        $section = $this->section($subject, 'RECONCILE', 5);
        Enrollment::factory()->pending()->create([
            'user_id' => $otherStudent->id,
            'program_id' => $program->id,
            'school_year' => '2026-2027',
            'semester' => 1,
            'subject_ids' => [$subject->id],
        ]);

        $case = $this->returnForReplacement($registrar, $enrollment, $subject);
        $this->actingAs($student)
            ->get(route('portal.enrollment.revise', $enrollment))
            ->assertOk()
            ->assertSee('must reconcile those records')
            ->assertDontSee('Section RECONCILE');

        $this->assertSame(5, app(\App\Services\EnrollmentSubjectReplacementService::class)
            ->remainingSeats($section, $enrollment));
        $this->assertTrue(app(\App\Services\EnrollmentSubjectReplacementService::class)
            ->requiresCapacityReconciliation($enrollment, $case->items->first()));

        $this->from(route('portal.enrollment.revise', $enrollment))
            ->actingAs($student)
            ->post(route('portal.enrollment.revise.submit', $enrollment), [
                'confirm_revision' => '1',
                'replacements' => [$case->items->first()->id => $section->id],
            ])
            ->assertSessionHasErrors([
                'replacements' => 'Section capacity cannot be confirmed until the Registrar reconciles active enrollments without a recorded section assignment.',
            ]);
    }

    public function test_section_capacity_cannot_be_reduced_while_active_assignments_are_unknown(): void
    {
        $admin = $this->makeUserWithRole('admin');
        $program = Program::factory()->create();
        $subject = CourseSubject::factory()->for($program)->create(['classification' => 'minor']);
        $section = $this->section($subject, 'LOCKED', 5);
        Enrollment::factory()->pending()->create([
            'program_id' => $program->id,
            'school_year' => '2026-2027',
            'semester' => 1,
            'subject_ids' => [$subject->id],
        ]);

        $this->actingAs($admin)
            ->from(route('admin.programs.index', ['program' => $program->id]))
            ->post(route('admin.programs.subjects.schedule.store', $subject), [
                'section_code' => 'LOCKED',
                'hosting_program_id' => $program->id,
                'capacity' => 4,
                'is_active' => 1,
                'day_pattern' => 'MWF',
                'time_start' => '08:00',
                'time_end' => '09:00',
                'room' => 'A101',
                'instructor_name' => 'Instructor',
            ])
            ->assertSessionHasErrors('capacity');

        $this->assertSame(5, $section->fresh()->capacity);
    }

    public function test_approved_enrollment_and_payment_cannot_be_changed_by_replacement_actions(): void
    {
        $student = $this->makeUserWithRole('student');
        $program = Program::factory()->create();
        $subject = CourseSubject::factory()->for($program)->create();
        $enrollment = Enrollment::factory()->create([
            'user_id' => $student->id,
            'program_id' => $program->id,
            'school_year' => '2026-2027',
            'semester' => 1,
            'subject_ids' => [$subject->id],
            'is_paid' => true,
            'status' => 'approved',
        ]);
        $payment = Payment::factory()->create([
            'enrollment_id' => $enrollment->id,
            'status' => 'verified',
            'refund_status' => 'not_required',
        ]);
        $request = EnrollmentReplacementRequest::create([
            'enrollment_id' => $enrollment->id,
            'requested_by' => $student->id,
            'status' => 'open',
            'reason' => 'Stale request used to verify approval guards.',
        ]);
        $item = $request->items()->create(['original_subject_id' => $subject->id]);
        $section = $this->section($subject, 'APPROVED');

        $this->actingAs($student)
            ->get(route('portal.enrollment.revise', $enrollment))
            ->assertNotFound();
        $this->post(route('portal.enrollment.revise.submit', $enrollment), [
            'confirm_revision' => '1',
            'replacements' => [$item->id => $section->id],
        ])->assertNotFound();

        $this->assertSame('approved', $enrollment->fresh()->status);
        $this->assertSame([$subject->id], $enrollment->fresh()->subject_ids);
        $this->assertSame('verified', $payment->fresh()->status);
        $this->assertDatabaseMissing('enrollment_subject_offerings', [
            'enrollment_id' => $enrollment->id,
            'curriculum_subject_id' => $subject->id,
            'class_schedule_id' => $section->id,
        ]);
    }

    public function test_unapproved_cross_program_subject_is_rejected_server_side(): void
    {
        $student = $this->makeUserWithRole('student');
        $registrar = $this->makeUserWithRole('registrar');
        $program = Program::factory()->create();
        $otherProgram = Program::factory()->create();
        $major = CourseSubject::factory()->for($program)->create(['classification' => 'major']);
        $unapproved = CourseSubject::factory()->for($otherProgram)->create(['classification' => 'major']);
        [$enrollment, $payment] = $this->paidEnrollment($student, $program, $major);
        $offering = $this->section($unapproved, 'OTHER-1');
        $case = $this->returnForReplacement($registrar, $enrollment, $major);

        $this->actingAs($student)->from(route('portal.enrollment.revise', $enrollment))
            ->post(route('portal.enrollment.revise.submit', $enrollment), [
                'confirm_revision' => '1',
                'replacements' => [$case->items->first()->id => $offering->id],
            ])
            ->assertSessionHasErrors('replacements');

        $this->assertSame('open', $case->fresh()->status);
        $this->assertSame('verified', $payment->fresh()->status);
        $this->assertSame(0, EnrollmentSubjectOffering::where('enrollment_id', $enrollment->id)->count());
    }

    public function test_student_refund_request_stays_pending_until_cashier_records_actual_refund(): void
    {
        $student = $this->makeUserWithRole('student');
        $registrar = $this->makeUserWithRole('registrar');
        $cashier = $this->makeUserWithRole('cashier');
        $program = Program::factory()->create();
        $subject = CourseSubject::factory()->for($program)->create();
        [$enrollment, $payment] = $this->paidEnrollment($student, $program, $subject);
        $case = $this->returnForReplacement($registrar, $enrollment, $subject);

        $this->actingAs($student)->post(route('portal.enrollment.replacement.refund', $case), [
            'reason' => 'I cannot continue this term.',
            'confirm_refund' => '1',
        ])->assertRedirect(route('portal.enrollment.index'));

        $this->assertSame('rejected', $enrollment->fresh()->status);
        $this->assertSame('pending', $payment->fresh()->refund_status);
        $this->assertSame('refund_requested', $case->fresh()->status);

        $this->actingAs($cashier)->post(route('cashier.payments.confirm-refund', $payment), [
            'refund_amount' => '500.00',
            'refund_reference' => 'MANUAL-REFUND-1',
        ])->assertRedirect(route('cashier.payments.show', $enrollment));

        $this->assertSame('refunded', $payment->fresh()->refund_status);
        $this->assertSame('refunded', $case->fresh()->status);
        $this->assertSame('verified', $payment->fresh()->status);

        $this->from(route('cashier.payments.show', $enrollment))
            ->post(route('cashier.payments.confirm-refund', $payment), [
                'refund_amount' => '500.00',
                'refund_reference' => 'MANUAL-REFUND-1',
            ])
            ->assertSessionHasErrors('refund_reference');
        $this->assertSame(1, Payment::where('enrollment_id', $enrollment->id)
            ->where('refund_status', 'refunded')
            ->count());
    }

    public function test_non_owner_cannot_open_another_students_replacement_page(): void
    {
        $student = $this->makeUserWithRole('student');
        $otherStudent = $this->makeUserWithRole('student');
        $registrar = $this->makeUserWithRole('registrar');
        $program = Program::factory()->create();
        $subject = CourseSubject::factory()->for($program)->create();
        [$enrollment] = $this->paidEnrollment($student, $program, $subject);
        $this->section($subject, 'OPEN-1');
        $this->returnForReplacement($registrar, $enrollment, $subject);

        $this->actingAs($otherStudent)
            ->get(route('portal.enrollment.revise', $enrollment))
            ->assertForbidden();
    }

    public function test_inactive_or_full_offerings_are_not_offered_or_accepted(): void
    {
        $student = $this->makeUserWithRole('student');
        $registrar = $this->makeUserWithRole('registrar');
        $program = Program::factory()->create();
        $subject = CourseSubject::factory()->for($program)->create();
        [$enrollment] = $this->paidEnrollment($student, $program, $subject);
        $full = $this->section($subject, 'FULL', 1);
        $inactive = $this->section($subject, 'CLOSED', 3, ['is_active' => false]);
        $occupant = Enrollment::factory()->pending()->create([
            'program_id' => $program->id,
            'school_year' => '2026-2027',
            'semester' => 1,
            'subject_ids' => [$subject->id],
        ]);
        EnrollmentSubjectOffering::create([
            'enrollment_id' => $occupant->id,
            'curriculum_subject_id' => $subject->id,
            'class_schedule_id' => $full->id,
        ]);
        $case = $this->returnForReplacement($registrar, $enrollment, $subject);

        $this->actingAs($student)
            ->get(route('portal.enrollment.revise', $enrollment))
            ->assertOk()
            ->assertDontSee('FULL')
            ->assertDontSee('CLOSED');

        foreach ([$full, $inactive] as $offering) {
            $this->from(route('portal.enrollment.revise', $enrollment))
                ->post(route('portal.enrollment.revise.submit', $enrollment), [
                    'confirm_revision' => '1',
                    'replacements' => [$case->items->first()->id => $offering->id],
                ])
                ->assertSessionHasErrors('replacements');
        }
    }

    public function test_two_students_cannot_claim_the_same_final_section_seat(): void
    {
        $registrar = $this->makeUserWithRole('registrar');
        $program = Program::factory()->create();
        $subject = CourseSubject::factory()->for($program)->create(['classification' => 'minor']);
        $finalSeat = $this->section($subject, 'LAST', 1);
        $firstStudent = $this->makeUserWithRole('student');
        [$firstEnrollment] = $this->paidEnrollment($firstStudent, $program, $subject);
        $firstCase = $this->returnForReplacement($registrar, $firstEnrollment, $subject);

        $this->actingAs($firstStudent)->post(route('portal.enrollment.revise.submit', $firstEnrollment), [
            'confirm_revision' => '1',
            'replacements' => [$firstCase->items->first()->id => $finalSeat->id],
        ])->assertRedirect(route('portal.enrollment.index'));

        $secondStudent = $this->makeUserWithRole('student');
        [$secondEnrollment] = $this->paidEnrollment($secondStudent, $program, $subject);
        $secondCase = $this->returnForReplacement($registrar, $secondEnrollment, $subject);
        $this->actingAs($secondStudent)
            ->from(route('portal.enrollment.revise', $secondEnrollment))
            ->post(route('portal.enrollment.revise.submit', $secondEnrollment), [
                'confirm_revision' => '1',
                'replacements' => [$secondCase->items->first()->id => $finalSeat->id],
            ])
            ->assertSessionHasErrors('replacements');

        $this->assertSame(1, EnrollmentSubjectOffering::where('class_schedule_id', $finalSeat->id)->count());
    }

    public function test_replacement_section_cannot_conflict_with_an_unaffected_subject(): void
    {
        $student = $this->makeUserWithRole('student');
        $registrar = $this->makeUserWithRole('registrar');
        $program = Program::factory()->create();
        $affectedSubject = CourseSubject::factory()->for($program)->create(['classification' => 'minor']);
        $unaffectedSubject = CourseSubject::factory()->for($program)->create(['classification' => 'major']);
        $fullSection = $this->section($affectedSubject, 'FULL', 1);
        $replacement = $this->section($affectedSubject, 'CONFLICT', 2);
        $unaffectedSection = $this->section($unaffectedSubject, 'OTHER', 20);
        $enrollment = Enrollment::factory()->pending()->create([
            'user_id' => $student->id,
            'program_id' => $program->id,
            'school_year' => '2026-2027',
            'semester' => 1,
            'subject_ids' => [$affectedSubject->id, $unaffectedSubject->id],
            'is_paid' => true,
        ]);
        Payment::factory()->create([
            'enrollment_id' => $enrollment->id,
            'status' => 'verified',
            'refund_status' => 'not_required',
        ]);
        EnrollmentSubjectOffering::create([
            'enrollment_id' => $enrollment->id,
            'curriculum_subject_id' => $affectedSubject->id,
            'class_schedule_id' => $fullSection->id,
        ]);
        EnrollmentSubjectOffering::create([
            'enrollment_id' => $enrollment->id,
            'curriculum_subject_id' => $unaffectedSubject->id,
            'class_schedule_id' => $unaffectedSection->id,
        ]);
        $case = $this->returnForReplacement($registrar, $enrollment, $affectedSubject, $fullSection);

        $this->actingAs($student)
            ->from(route('portal.enrollment.revise', $enrollment))
            ->post(route('portal.enrollment.revise.submit', $enrollment), [
                'confirm_revision' => '1',
                'replacements' => [$case->items->first()->id => $replacement->id],
            ])
            ->assertSessionHasErrors('replacements');

        $this->assertSame($fullSection->id, $enrollment->subjectOfferings()
            ->where('curriculum_subject_id', $affectedSubject->id)
            ->value('class_schedule_id'));
    }
}
