<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\StudentProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\SeedsRoles;
use Tests\TestCase;

class EnrollmentAvailabilityTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Setting::set('current_school_year', '2026-2027');
        Setting::set('current_semester', '2nd');
    }

    public function test_closed_enrollment_blocks_the_form_and_direct_submission_even_with_a_secondary_staff_role(): void
    {
        $student = $this->makeUserWithRole('student');
        $student->assignRole('admin');
        $subject = CourseSubject::factory()->create(['semester' => 2, 'year_level' => 1]);
        Setting::set('enrollment_open', '0');
        $this->actingAs($student)->get(route('portal.enrollment.create'))
            ->assertRedirect(route('portal.enrollment.index'))->assertSessionHas('error');
        $this->post(route('portal.enrollment.store'), [
            'program_id' => $subject->program_id, 'semester' => 2, 'year_level' => 1,
            'subject_ids' => [$subject->id], 'enrollment_open' => 1,
        ])->assertSessionHasErrors('enrollment');
        $this->assertDatabaseCount('enrollments', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_closing_does_not_rewrite_or_block_existing_cashier_obligations(): void
    {
        $enrollment = Enrollment::factory()->pending()->create(['school_year' => '2026-2027', 'semester' => 1]);
        $payment = Payment::factory()->gcashPending()->create(['enrollment_id' => $enrollment->id]);
        Setting::set('enrollment_open', '0');
        $this->actingAs($this->makeUserWithRole('cashier'))
            ->post(route('cashier.payments.verify', $payment))->assertSessionHasNoErrors();
        $this->assertSame('verified', $payment->fresh()->status);
        $this->assertSame($enrollment->id, $payment->fresh()->enrollment_id);
        $this->assertSame('2026-2027', $enrollment->fresh()->school_year);
        $this->assertSame(1, (int) $enrollment->fresh()->semester);
        $this->assertSame('pending', $enrollment->fresh()->status);
    }

    public function test_new_term_uses_its_curriculum_and_preserves_the_previous_term(): void
    {
        $student = $this->makeUserWithRole('student');
        $subject = CourseSubject::factory()->create(['semester' => 2, 'year_level' => 1]);
        $old = Enrollment::factory()->create(['user_id' => $student->id, 'program_id' => $subject->program_id,
            'school_year' => '2026-2027', 'semester' => 1, 'year_level' => 1, 'status' => 'approved']);
        $payment = Payment::factory()->create(['enrollment_id' => $old->id]);
        $before = $old->fresh()->getAttributes();
        $financialBefore = $payment->fresh()->getAttributes();
        $payload = ['program_id' => $subject->program_id, 'semester' => 2, 'year_level' => 1, 'subject_ids' => [$subject->id]];
        $this->actingAs($student)->post(route('portal.enrollment.store'), $payload)->assertSessionHasNoErrors();
        $new = Enrollment::where('user_id', $student->id)->where('semester', 2)->sole();
        $this->assertSame('2026-2027', $new->school_year);
        $this->assertSame(1, (int) $new->year_level);
        $this->assertSame([$subject->id], $new->prescribed_subject_ids);
        $this->assertTrue($new->requires_section_assignment);
        $this->post(route('portal.enrollment.store'), $payload)->assertSessionHas('error');
        $this->assertDatabaseCount('enrollments', 2);
        $this->assertSame($before, $old->fresh()->getAttributes());
        $this->assertSame($financialBefore, $payment->fresh()->getAttributes());
    }

    public function test_academic_setting_failure_rolls_back_the_whole_switch_and_audit(): void
    {
        $before = Setting::academicSettings();
        $this->actingAs($this->makeUserWithRole('admin'))->withoutExceptionHandling();
        AuditLog::creating(function ($audit) {
            if ($audit->action === 'settings.academic.updated') {
                throw new \RuntimeException('Injected academic audit failure');
            }
        });
        try {
            try {
                $this->put(route('admin.settings.academic.update'), [
                    'current_school_year' => '2027-2028', 'current_semester' => '1st',
                    'semester_starts_on' => '2027-06-01', 'semester_ends_on' => '2027-10-31',
                ]);
                $this->fail('The injected failure must abort the settings transaction.');
            } catch (\RuntimeException $exception) {
                $this->assertSame('Injected academic audit failure', $exception->getMessage());
            }
        } finally {
            Event::forget('eloquent.creating: '.AuditLog::class);
            $this->withExceptionHandling();
        }
        $this->assertSame($before, Setting::academicSettings());
        $this->assertDatabaseMissing('audit_logs', ['action' => 'settings.academic.updated']);
    }

    public function test_unconfigured_open_state_cannot_create_an_enrollment(): void
    {
        Setting::where('key', 'enrollment_open')->delete();
        $subject = CourseSubject::factory()->create(['semester' => 2, 'year_level' => 1]);
        $this->actingAs($this->makeUserWithRole('student'))->post(route('portal.enrollment.store'), [
            'program_id' => $subject->program_id, 'semester' => 2, 'year_level' => 1, 'subject_ids' => [$subject->id],
        ])->assertSessionHasErrors('enrollment');
        $this->assertDatabaseCount('enrollments', 0);
    }

    public function test_closed_enrollment_resumes_the_same_paid_rejection_without_a_new_collection(): void
    {
        $student = $this->makeUserWithRole('student');
        $subject = CourseSubject::factory()->create(['semester' => 2, 'year_level' => 1]);
        $enrollment = Enrollment::factory()->paid()->create(['user_id' => $student->id,
            'program_id' => $subject->program_id, 'school_year' => '2026-2027', 'semester' => 2,
            'subject_ids' => [$subject->id], 'status' => 'rejected']);
        $payment = Payment::factory()->create(['enrollment_id' => $enrollment->id]);
        $before = $payment->fresh()->getAttributes();
        Setting::set('enrollment_open', '0');
        $destination = route('portal.enrollment.rejected-subjects', $enrollment);
        $this->actingAs($student)->get(route('portal.enrollment.create'))->assertRedirect($destination);
        $this->post(route('portal.enrollment.store'), ['program_id' => $subject->program_id,
            'year_level' => 1, 'semester' => 2, 'subject_ids' => [$subject->id]])->assertRedirect($destination);
        $this->assertDatabaseCount('enrollments', 1);
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame($before, $payment->fresh()->getAttributes());
    }

    public function test_previous_term_cor_and_profile_survive_closed_second_semester(): void
    {
        $student = $this->makeUserWithRole('student');
        $enrollment = Enrollment::factory()->paid()->create(['user_id' => $student->id,
            'school_year' => '2026-2027', 'semester' => 1, 'year_level' => 1]);
        StudentProfile::createForEnrollmentIfMissing($student, $enrollment);
        $profile = $student->studentProfile()->sole();
        $before = $profile->fresh()->getAttributes();
        Setting::set('enrollment_open', '0');
        $this->actingAs($student)->get(route('portal.cor.show', ['enrollment' => $enrollment->id]))
            ->assertOk()->assertViewHas('enrollment', fn ($row) => $row->id === $enrollment->id
                && (int) $row->semester === 1 && $row->school_year === '2026-2027');
        $this->get(route('portal.cor.download', ['enrollment' => $enrollment->id]))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame($before, $profile->fresh()->getAttributes());
        $this->assertSame(1, (int) $enrollment->fresh()->year_level);
        $this->assertTrue($student->fresh()->hasRole('student'));
    }
}
