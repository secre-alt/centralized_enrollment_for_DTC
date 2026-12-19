<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ClassSchedule;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\TimetableDraft;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\SeedsRoles;
use Tests\TestCase;

class EnrollmentAutomaticSectionsTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Setting::set('current_school_year', '2026-2027');
        Setting::set('current_semester', '1st');
        Setting::set('enrollment_fee', 500);
        Storage::fake('local');
    }

    private function subjects()
    {
        $first = CourseSubject::factory()->create(['year_level' => 1, 'semester' => 1]);
        $second = CourseSubject::factory()->create(['program_id' => $first->program_id, 'year_level' => 1, 'semester' => 1]);

        return collect([$first, $second]);
    }

    private function group($subjects, string $code = 'BSTM 1A', int $capacity = 30, array $attributes = []): array
    {
        $group = TimetableDraft::create($attributes + ['program_id' => $subjects->first()->program_id,
            'year_level' => 1, 'semester' => 1, 'school_year' => '2026-2027', 'group_code' => $code,
            'capacity' => $capacity, 'created_by' => $this->makeUserWithRole('admin')->id,
            'status' => 'published', 'configuration' => []]);
        $schedules = collect();
        foreach ($subjects as $index => $subject) {
            $schedules->push(ClassSchedule::create(['timetable_draft_id' => $group->id,
                'course_subject_id' => $subject->id, 'hosting_program_id' => $subject->program_id,
                'section_code' => $code, 'school_year' => $group->school_year, 'semester' => $group->semester,
                'capacity' => $capacity, 'is_active' => true, 'requires_irregular' => false, 'day_pattern' => 'MWF',
                'time_start' => sprintf('%02d:00', 8 + $index), 'time_end' => sprintf('%02d:00', 9 + $index), 'room' => '1T']));
        }

        return [$group, $schedules];
    }

    private function submit($student, $subjects, array $extra = []): Enrollment
    {
        $this->actingAs($student)->post(route('portal.enrollment.store'), $extra + [
            'program_id' => $subjects->first()->program_id, 'year_level' => 1, 'semester' => 1,
            'subject_ids' => $subjects->pluck('id')->all(),
        ])->assertSessionHasNoErrors()->assertRedirect();

        return Enrollment::where('user_id', $student->id)->latest('id')->firstOrFail();
    }

    public function test_submission_assigns_complete_published_group_without_approval_or_payment(): void
    {
        $subjects = $this->subjects();
        [$group, $schedules] = $this->group($subjects);
        $student = $this->makeUserWithRole('student');
        $enrollment = $this->submit($student, $subjects);
        $this->assertFalse($enrollment->requires_section_assignment);
        $this->assertFalse($enrollment->is_paid);
        $this->assertFalse($enrollment->is_irregular);
        $this->assertSame('pending', $enrollment->status);
        $this->assertSame($subjects->pluck('id')->all(), $enrollment->subject_ids);
        $this->assertSame($schedules->pluck('id')->all(), $enrollment->subjectOfferings()->orderBy('curriculum_subject_id')->pluck('class_schedule_id')->all());
        $this->assertSame(0, Payment::count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'enrollment.sections_assigned', 'user_id' => $student->id]);
        $this->actingAs($student)->get(route('portal.enrollment.index'))->assertOk()->assertSee('Assigned sections and timetable')->assertSee($group->group_code);
        $this->actingAs($student)->post(route('portal.enrollment.store'), ['program_id' => $subjects->first()->program_id,
            'year_level' => 1, 'semester' => 1, 'subject_ids' => $subjects->pluck('id')->all()])->assertRedirect(route('portal.dashboard'));
        $this->assertSame(1, Enrollment::where('user_id', $student->id)->count());
        $this->assertSame(2, $enrollment->subjectOfferings()->count());
    }

    public function test_full_first_group_is_skipped_without_splitting_the_load(): void
    {
        $subjects = $this->subjects();
        [, $first] = $this->group($subjects, 'BSTM 1A', 1);
        [, $second] = $this->group($subjects, 'BSTM 1B', 1);
        $occupant = Enrollment::factory()->pending()->create(['program_id' => $subjects->first()->program_id,
            'school_year' => '2026-2027', 'semester' => 1, 'subject_ids' => [$subjects->first()->id]]);
        $occupant->subjectOfferings()->create(['curriculum_subject_id' => $subjects->first()->id, 'class_schedule_id' => $first->first()->id]);
        $enrollment = $this->submit($this->makeUserWithRole('student'), $subjects);
        $this->assertFalse($enrollment->requires_section_assignment);
        $this->assertFalse($enrollment->is_irregular);
        $this->assertSame($second->pluck('id')->all(), $enrollment->subjectOfferings()->orderBy('curriculum_subject_id')->pluck('class_schedule_id')->all());
    }

    public function test_no_complete_group_leaves_hold_visible_to_student_and_registrar(): void
    {
        // Wall-clock corrections must not expire this multi-page workflow fixture.
        $this->freezeTime();
        $subjects = $this->subjects();
        $this->group($subjects->take(1));
        $student = $this->makeUserWithRole('student');
        $enrollment = $this->submit($student, $subjects);
        $this->assertTrue($enrollment->requires_section_assignment);
        $this->assertSame(0, $enrollment->subjectOfferings()->count());
        $this->get(route('portal.enrollment.index'))->assertOk()->assertSee('Wait for Registrar section assignment')->assertDontSee('Pay tuition balance');
        $this->get(route('portal.enrollment.payment-info', $enrollment))->assertOk()->assertSee('Sections needed before payment')->assertDontSee('name="proof_of_payment"', false);
        $this->get(route('portal.dashboard'))->assertOk()->assertSee('Wait for Section Assignment')->assertDontSee('Proceed to Payment');
        $registrar = $this->makeUserWithRole('registrar');
        $this->actingAs($registrar)->get(route('registrar.enrollments.index'))->assertOk()->assertSee('Sections needed')
            ->assertViewHas('enrollments', fn ($rows) => $rows->contains('id', $enrollment->id));
        $this->get(route('registrar.enrollments.show', $enrollment))->assertOk()->assertSee('Assign sections')->assertSee('name="section_choices['.$subjects->first()->id.']"', false)
            ->assertSee('rg-enrollment-summary')->assertSee('rg-enrollment-subject-row')
            ->assertSee('Assign one section to every subject before payment.')
            ->assertDontSee('Registrar review is available after the Cashier verifies the enrollment fee.')
            ->assertSee('form="approve-enrollment-'.$enrollment->id.'"', false);
    }

    public function test_invalid_group_members_are_skipped_without_changing_regular_status(): void
    {
        $subjects = $this->subjects();
        [, $mismatched] = $this->group($subjects, 'MISMATCH');
        $mismatched->last()->update(['section_code' => 'ANOTHER SECTION']);
        [, $irregular] = $this->group($subjects, 'IRREGULAR');
        $irregular->first()->update(['requires_irregular' => true]);
        [, $conflicting] = $this->group($subjects, 'CONFLICT');
        $conflicting->last()->update(['time_start' => '08:30', 'time_end' => '09:30']);
        [, $valid] = $this->group($subjects, 'BSTM 1B');

        $enrollment = $this->submit($this->makeUserWithRole('student'), $subjects);

        $this->assertFalse($enrollment->is_irregular);
        $this->assertSame($subjects->pluck('id')->all(), $enrollment->subject_ids);
        $this->assertSame($valid->pluck('id')->all(), $enrollment->subjectOfferings()->orderBy('curriculum_subject_id')->pluck('class_schedule_id')->all());
    }

    public function test_regular_manual_mixed_sections_are_rejected_even_with_a_reason(): void
    {
        $subjects = $this->subjects();
        $enrollment = $this->submit($this->makeUserWithRole('student'), $subjects);
        [, $first] = $this->group($subjects, 'BSTM 1A');
        [, $second] = $this->group($subjects, 'BSTM 1B');
        $payload = ['record_sections' => 1, 'section_choices' => [
            $subjects->first()->id => $first->first()->id,
            $subjects->last()->id => $second->last()->id,
        ]];
        $this->actingAs($this->makeUserWithRole('registrar'))
            ->post(route('registrar.enrollments.approve', $enrollment), $payload)
            ->assertSessionHasErrors('section_choices');
        $this->assertTrue($enrollment->fresh()->requires_section_assignment);
        $this->assertSame(0, $enrollment->subjectOfferings()->count());

        $reason = 'Reviewed with the student; a complete block is unavailable.';
        $this->post(route('registrar.enrollments.approve', $enrollment), $payload + ['section_exception_reason' => $reason])
            ->assertSessionHasErrors('section_choices');
        $this->assertTrue($enrollment->fresh()->requires_section_assignment);
        $this->assertFalse($enrollment->fresh()->is_irregular);
        $this->assertFalse($enrollment->fresh()->is_paid);
        $this->assertSame('pending', $enrollment->fresh()->status);
        $this->assertSame(0, $enrollment->subjectOfferings()->count());
    }

    public function test_regular_subset_is_rejected_and_complete_load_is_snapshotted(): void
    {
        $subjects = $this->subjects();
        $student = $this->makeUserWithRole('student');
        $this->actingAs($student)->post(route('portal.enrollment.store'), [
            'program_id' => $subjects->first()->program_id, 'year_level' => 1, 'semester' => 1,
            'subject_ids' => [$subjects->first()->id],
        ])->assertSessionHasErrors('subject_ids');
        $this->assertSame(0, Enrollment::where('user_id', $student->id)->count());
        $enrollment = $this->submit($student, $subjects);
        $this->assertSame($subjects->pluck('id')->all(), $enrollment->prescribed_subject_ids);
    }

    public function test_cohort_links_require_an_earlier_same_program_origin_and_are_preserved_after_assignment(): void
    {
        $subjects = $this->subjects();
        [$origin] = $this->group($subjects);
        [$next] = $this->group($subjects, 'BSTM 1A', 30, ['semester' => 2]);
        $admin = $this->makeUserWithRole('admin');
        $this->actingAs($admin)->patch(route('admin.timetables.section-name', $origin), [
            'group_code' => $origin->group_code, 'cohort_origin_id' => $next->id,
        ])->assertSessionHasErrors('cohort_origin_id');
        $this->patch(route('admin.timetables.section-name', $next), [
            'group_code' => $next->group_code, 'cohort_origin_id' => $origin->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame((int) $origin->id, (int) $next->fresh()->cohort_origin_id);
        $enrollment = $this->submit($this->makeUserWithRole('student'), $subjects);
        $this->actingAs($admin)->delete(route('admin.timetables.destroy', $origin))->assertSessionHasErrors('timetable');
        $this->assertSame((int) $origin->id, (int) $enrollment->fresh()->original_cohort_id);
    }

    public function test_registrar_block_reassignment_is_atomic_audited_and_preserves_original_cohort(): void
    {
        $subjects = $this->subjects();
        [$origin, $first] = $this->group($subjects);
        [$target, $second] = $this->group($subjects, 'BSTM 1B');
        $student = $this->makeUserWithRole('student');
        $enrollment = $this->submit($student, $subjects);
        $payload = ['record_sections' => 1, 'target_group_id' => $target->id];
        $this->post(route('registrar.enrollments.approve', $enrollment), $payload)->assertForbidden();
        $this->actingAs($this->makeUserWithRole('registrar'))
            ->post(route('registrar.enrollments.approve', $enrollment), $payload)->assertSessionHasErrors('section_exception_reason');
        $payload['section_exception_reason'] = 'Reviewed complete-block transfer with student.';
        $second->last()->update(['time_start' => '08:30', 'time_end' => '09:30']);
        $this->post(route('registrar.enrollments.approve', $enrollment), $payload)->assertSessionHasErrors();
        $this->assertSame($first->pluck('id')->all(), $enrollment->subjectOfferings()->orderBy('curriculum_subject_id')->pluck('class_schedule_id')->all());
        $second->last()->update(['time_start' => '09:00', 'time_end' => '10:00']);
        $this->post(route('registrar.enrollments.approve', $enrollment), $payload)->assertSessionHasNoErrors();
        $this->assertFalse($enrollment->fresh()->is_irregular);
        $this->assertSame((int) $origin->id, (int) $enrollment->fresh()->original_cohort_id);
        $this->assertSame($second->pluck('id')->all(), $enrollment->subjectOfferings()->orderBy('curriculum_subject_id')->pluck('class_schedule_id')->all());
        $audit = AuditLog::where('action', 'enrollment.block_reassigned')->latest('id')->firstOrFail();
        $this->assertSame($payload['section_exception_reason'], $audit->metadata['reason']);
        $this->assertSame($first->pluck('id', 'course_subject_id')->all(), $audit->metadata['previous_assignments']);
        $this->assertSame(0, Payment::count());
        $this->post(route('registrar.enrollments.approve', $enrollment), $payload)->assertSessionHasErrors('target_group_id');
        $this->assertSame(1, AuditLog::where('action', 'enrollment.block_reassigned')->count());
        $enrollment->update(['status' => 'approved']);
        $this->post(route('registrar.enrollments.approve', $enrollment), $payload)->assertSessionHasErrors('enrollment');
    }

    public function test_continuing_student_waits_for_original_cohort_even_when_another_block_is_open(): void
    {
        $subjects = $this->subjects();
        [$origin] = $this->group($subjects);
        $student = $this->makeUserWithRole('student');
        $old = $this->submit($student, $subjects);
        $old->update(['status' => 'approved']);
        Setting::set('current_semester', '2nd');
        $next = collect([CourseSubject::factory()->create(['program_id' => $subjects->first()->program_id, 'year_level' => 1, 'semester' => 2])]);
        [$other] = $this->group($next, 'BSTM 1B', 30, ['semester' => 2]);
        $this->actingAs($student)->post(route('portal.enrollment.store'), [
            'program_id' => $subjects->first()->program_id, 'year_level' => 1, 'semester' => 2,
            'subject_ids' => $next->pluck('id')->all(),
        ])->assertSessionHasNoErrors();
        $current = Enrollment::where('user_id', $student->id)->where('semester', 2)->firstOrFail();
        $this->assertTrue($current->requires_section_assignment);
        $this->assertSame((int) $origin->id, (int) $current->original_cohort_id);
        [$linked, $schedules] = $this->group($next, 'BSTM 1A', 30, ['semester' => 2, 'cohort_origin_id' => $origin->id]);
        $this->actingAs($this->makeUserWithRole('registrar'))->post(route('registrar.enrollments.approve', $current), ['record_sections' => 1, 'quick_assign' => 1])->assertSessionHasNoErrors();
        $this->assertSame($schedules->pluck('id')->all(), $current->subjectOfferings()->pluck('class_schedule_id')->all());
        $this->assertFalse($current->fresh()->is_irregular);
    }

    public function test_quick_assignment_keeps_a_hold_until_one_complete_group_is_available(): void
    {
        $subjects = $this->subjects();
        $enrollment = $this->submit($this->makeUserWithRole('student'), $subjects);
        $this->actingAs($this->makeUserWithRole('registrar'))
            ->post(route('registrar.enrollments.approve', $enrollment), ['record_sections' => 1, 'quick_assign' => 1])
            ->assertSessionHasErrors('section_choices');
        $this->assertTrue($enrollment->fresh()->requires_section_assignment);
        [, $schedules] = $this->group($subjects);
        $this->post(route('registrar.enrollments.approve', $enrollment), ['record_sections' => 1, 'quick_assign' => 1])
            ->assertSessionHasNoErrors();
        $this->assertFalse($enrollment->fresh()->requires_section_assignment);
        $this->assertSame($schedules->pluck('id')->all(), $enrollment->subjectOfferings()->orderBy('curriculum_subject_id')->pluck('class_schedule_id')->all());
        $this->assertSame(0, Payment::count());
    }

    public function test_student_can_replace_a_full_subject_with_a_different_program_subject_before_payment(): void
    {
        $subjects = $this->subjects();
        [, $schedules] = $this->group($subjects, 'BSTM 1A', 1);
        $occupant = Enrollment::factory()->pending()->create(['program_id' => $subjects->first()->program_id,
            'school_year' => '2026-2027', 'semester' => 1, 'subject_ids' => [$subjects->first()->id]]);
        $occupant->subjectOfferings()->create(['curriculum_subject_id' => $subjects->first()->id,
            'class_schedule_id' => $schedules->first()->id]);
        $replacement = CourseSubject::factory()->create(['program_id' => $subjects->first()->program_id,
            'year_level' => 2, 'semester' => 1]);
        $alternative = ClassSchedule::create(['course_subject_id' => $replacement->id,
            'hosting_program_id' => $replacement->program_id, 'section_code' => 'BSTM 2A',
            'school_year' => '2026-2027', 'semester' => 1, 'capacity' => 1, 'is_active' => true,
            'requires_irregular' => false, 'day_pattern' => 'MWF', 'time_start' => '09:00',
            'time_end' => '10:00', 'room' => '2T']);
        $student = $this->makeUserWithRole('student');
        $response = $this->actingAs($student)->post(route('portal.enrollment.store'), [
            'program_id' => $subjects->first()->program_id, 'year_level' => 1, 'semester' => 1,
            'subject_ids' => $subjects->pluck('id')->all(),
        ]);
        $enrollment = Enrollment::where('user_id', $student->id)->latest('id')->firstOrFail();
        $response->assertSessionHasNoErrors()->assertRedirect(route('portal.enrollment.index'));
        $this->assertTrue($enrollment->requires_section_assignment);
        $this->get(route('portal.enrollment.choose-subjects', $enrollment))->assertOk()
            ->assertSee($replacement->subject_code);
        $choices = [$subjects->first()->id => $alternative->id,
            $subjects->last()->id => $schedules->last()->id];
        $this->post(route('portal.enrollment.choose-subjects.save', $enrollment),
            ['offerings' => $choices, 'confirm_change' => 1])->assertSessionHasErrors('replacements');
        $this->assertTrue($enrollment->fresh()->requires_section_assignment);
        $this->assertSame($subjects->pluck('id')->all(), $enrollment->fresh()->subject_ids);
        $this->assertSame(0, $enrollment->subjectOfferings()->count());
        $alternative->update(['time_start' => '10:00', 'time_end' => '11:00']);
        $this->post(route('portal.enrollment.choose-subjects.save', $enrollment),
            ['offerings' => $choices, 'confirm_change' => 1])->assertSessionHasNoErrors();
        $this->assertFalse($enrollment->fresh()->requires_section_assignment);
        $this->assertTrue($enrollment->fresh()->is_irregular);
        $this->assertSame('pending', $enrollment->fresh()->status);
        $this->assertFalse($enrollment->fresh()->is_paid);
        $this->assertEqualsCanonicalizing([$replacement->id, $subjects->last()->id], $enrollment->fresh()->subject_ids);
        $this->assertSame(2, $enrollment->subjectOfferings()->count());
        $this->assertSame(0, Payment::count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'enrollment.unpaid_subjects_revised', 'user_id' => $student->id]);
        $this->post(route('portal.enrollment.choose-subjects.save', $enrollment),
            ['offerings' => $choices, 'confirm_change' => 1])->assertNotFound();
    }

    public function test_unpaid_subject_choice_rejects_full_and_foreign_classes_without_changing_the_hold(): void
    {
        $subjects = $this->subjects();
        [, $schedules] = $this->group($subjects, 'BSTM 1A', 1);
        $occupant = Enrollment::factory()->pending()->create(['program_id' => $subjects->first()->program_id,
            'school_year' => '2026-2027', 'semester' => 1, 'subject_ids' => [$subjects->first()->id]]);
        $occupant->subjectOfferings()->create(['curriculum_subject_id' => $subjects->first()->id,
            'class_schedule_id' => $schedules->first()->id]);
        $enrollment = $this->submit($this->makeUserWithRole('student'), $subjects);
        $choices = $schedules->pluck('id', 'course_subject_id')->all();
        $this->post(route('portal.enrollment.choose-subjects.save', $enrollment),
            ['offerings' => $choices, 'confirm_change' => 1])->assertSessionHasErrors();
        $this->assertTrue($enrollment->fresh()->requires_section_assignment);
        $this->assertSame(0, $enrollment->subjectOfferings()->count());
        $this->actingAs($this->makeUserWithRole('student'))
            ->get(route('portal.enrollment.choose-subjects', $enrollment))->assertForbidden();
    }

    public function test_hold_blocks_payment_upload_cash_collection_and_crafted_gcash_verification(): void
    {
        $subjects = $this->subjects();
        $student = $this->makeUserWithRole('student');
        $enrollment = $this->submit($student, $subjects);
        $this->post(route('portal.enrollment.payment.gcash', $enrollment), ['reference_number' => 'AUTO-HOLD-001',
            'proof_of_payment' => UploadedFile::fake()->image('proof.png')])->assertSessionHas('error');
        $this->assertSame([], Storage::disk('local')->allFiles());
        $cashier = $this->makeUserWithRole('cashier');
        $this->actingAs($cashier)->post(route('cashier.payments.store', $enrollment))->assertSessionHasErrors('payment');
        $this->assertSame(0, Payment::count());
        $payment = Payment::factory()->gcashPending()->create(['enrollment_id' => $enrollment->id]);
        $this->post(route('cashier.payments.verify', $payment))->assertStatus(422);
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertFalse($enrollment->fresh()->is_paid);
    }

    public function test_registrar_can_assign_before_payment_then_cashier_and_final_review_continue(): void
    {
        $subjects = $this->subjects();
        $student = $this->makeUserWithRole('student');
        $enrollment = $this->submit($student, $subjects);
        [, $schedules] = $this->group($subjects);
        $choices = $schedules->pluck('id', 'course_subject_id')->all();
        $registrar = $this->makeUserWithRole('registrar');
        $this->actingAs($registrar)->post(route('registrar.enrollments.approve', $enrollment), ['section_choices' => $choices])->assertSessionHasErrors('enrollment');
        $this->post(route('registrar.enrollments.approve', $enrollment), ['record_sections' => 1, 'section_choices' => $choices])->assertSessionHasNoErrors();
        $this->assertFalse($enrollment->fresh()->requires_section_assignment);
        $this->assertFalse($enrollment->fresh()->is_paid);
        $this->assertSame('pending', $enrollment->fresh()->status);
        $this->assertDatabaseMissing('student_profiles', ['user_id' => $student->id]);
        $this->post(route('registrar.enrollments.approve', $enrollment), ['record_sections' => 1, 'section_choices' => $choices])->assertSessionHasErrors('enrollment');
        $this->actingAs($this->makeUserWithRole('cashier'))->post(route('cashier.payments.store', $enrollment))->assertSessionHasNoErrors();
        $paymentBefore = $enrollment->payment()->firstOrFail()->getRawOriginal();
        $this->actingAs($registrar)->post(route('registrar.enrollments.approve', $enrollment))->assertSessionHasNoErrors();
        $this->assertSame('approved', $enrollment->fresh()->status);
        $this->assertSame($paymentBefore, $enrollment->payment()->firstOrFail()->getRawOriginal());
    }

    public function test_legacy_unknown_occupancy_blocks_auto_assignment_but_other_new_holds_do_not(): void
    {
        $subjects = $this->subjects();
        $firstHold = $this->submit($this->makeUserWithRole('student'), $subjects);
        $this->group($subjects);
        $assigned = $this->submit($this->makeUserWithRole('student'), $subjects);
        $this->assertFalse($assigned->requires_section_assignment);
        $legacy = Enrollment::factory()->pending()->create(['program_id' => $subjects->first()->program_id,
            'school_year' => '2026-2027', 'semester' => 1, 'subject_ids' => $subjects->pluck('id')->all()]);
        $this->assertFalse($legacy->requires_section_assignment);
        $blocked = $this->submit($this->makeUserWithRole('student'), $subjects);
        $this->assertTrue($blocked->requires_section_assignment);
        $this->assertTrue($firstHold->fresh()->requires_section_assignment);
    }

    public function test_drafts_demo_and_wrong_term_groups_never_assign_students(): void
    {
        $subjects = $this->subjects();
        $this->group($subjects, 'DRAFT', 30, ['status' => 'draft']);
        $this->group($subjects, 'DEMO', 30, ['is_demo' => true]);
        $this->group($subjects, 'OLD', 30, ['school_year' => '2025-2026']);
        $enrollment = $this->submit($this->makeUserWithRole('student'), $subjects);
        $this->assertTrue($enrollment->requires_section_assignment);
        $this->assertSame(0, $enrollment->subjectOfferings()->count());
    }

    public function test_failed_manual_assignment_keeps_hold_and_rolls_back_all_choices(): void
    {
        $subjects = $this->subjects();
        $enrollment = $this->submit($this->makeUserWithRole('student'), $subjects);
        [, $schedules] = $this->group($subjects);
        $schedules->last()->update(['is_active' => false]);
        $this->actingAs($this->makeUserWithRole('registrar'))->post(route('registrar.enrollments.approve', $enrollment),
            ['record_sections' => 1, 'section_choices' => $schedules->pluck('id', 'course_subject_id')->all()])->assertSessionHasErrors();
        $this->assertTrue($enrollment->fresh()->requires_section_assignment);
        $this->assertSame(0, $enrollment->subjectOfferings()->count());
        $this->assertSame(0, Payment::count());
    }

    public function test_section_hold_does_not_hide_a_separate_pending_refund(): void
    {
        $subjects = $this->subjects();
        $student = $this->makeUserWithRole('student');
        $old = Enrollment::factory()->create(['user_id' => $student->id, 'program_id' => $subjects->first()->program_id,
            'school_year' => '2026-2027', 'semester' => 1, 'status' => 'rejected', 'is_paid' => true]);
        $payment = Payment::factory()->create(['enrollment_id' => $old->id, 'status' => 'verified', 'refund_status' => 'pending']);
        $before = $payment->fresh()->getRawOriginal();
        $old->replacementRequests()->create(['requested_by' => $this->makeUserWithRole('registrar')->id,
            'status' => 'refund_requested', 'reason' => 'Student requested refund follow-up.', 'baseline_is_irregular' => false]);
        // Exercise an existing held record; new submissions now resume the paid rejection.
        $held = Enrollment::factory()->pending()->create(['user_id' => $student->id,
            'program_id' => $subjects->first()->program_id, 'school_year' => '2026-2027', 'semester' => 1,
            'subject_ids' => $subjects->pluck('id')->all(), 'requires_section_assignment' => true]);
        $this->actingAs($student)->get(route('portal.enrollment.payment-info', $held))->assertOk()->assertSee('Sections needed before payment')
            ->assertSee('Payment is blocked pending reconciliation.')->assertDontSee('name="proof_of_payment"', false);
        $this->assertSame($before, $payment->fresh()->getRawOriginal());
    }
}
