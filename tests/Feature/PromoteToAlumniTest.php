<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\SeedsRoles;
use Tests\TestCase;

/**
 * Covers the Registrar "Promote to Alumni" action.
 *
 * Business rules under test:
 *   - Registrar can promote a paid student; role becomes alumni, graduation_year is set.
 *   - Admin can also promote (same route middleware: registrar|admin).
 *   - graduation_year is required and must be a realistic integer.
 *   - Non-students (alumni, cashiers) cannot be promoted via this endpoint.
 *   - Students (and other non-registrars) cannot access the endpoint at all.
 *   - After promotion the user's student profile graduation_year is persisted.
 *   - After promotion the user no longer has the student role.
 */
class PromoteToAlumniTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    // ── helpers ───────────────────────────────────────────────────────────

    private function paidStudentWithProfile(): User
    {
        $student    = $this->makeUserWithRole('student');
        $enrollment = Enrollment::factory()->paid()->create(['user_id' => $student->id]);

        StudentProfile::firstOrCreate(
            ['user_id' => $student->id],
            [
                'student_number' => '2025-00001',
                'admission_type' => 'new_student',
                'enrolled_ay'    => '2024-2025',
            ]
        );

        return $student;
    }

    private function promoteRoute(User $user): string
    {
        return route('registrar.students.promote-alumni', $user);
    }

    public function test_direct_request_rejects_unpaid_or_unapproved_enrollments(): void
    {
        $this->actingAs($this->makeUserWithRole('registrar'));
        foreach ([['approved', false], ['pending', true], ['rejected', true]] as [$status, $paid]) {
            $student = $this->makeUserWithRole('student');
            $profile = StudentProfile::create(['user_id' => $student->id, 'student_number' => 'PROMO-'.$student->id]);
            Enrollment::factory()->create(['user_id' => $student->id, 'status' => $status, 'is_paid' => $paid]);
            $this->post($this->promoteRoute($student), ['graduation_year' => 2026])->assertSessionHasErrors('promotion');
            $this->assertTrue($student->fresh()->hasRole('student'));
            $this->assertNull($profile->fresh()->graduation_year);
        }
    }

    public function test_promotion_preserves_other_roles_and_records_audit_and_rejects_repeat(): void
    {
        $this->actingAs($this->makeUserWithRole('registrar'));
        $student = $this->paidStudentWithProfile();
        $enrollment = $student->enrollments()->firstOrFail();
        $payment = \App\Models\Payment::factory()->create(['enrollment_id' => $enrollment->id, 'status' => 'verified']);
        $originalPayment = $payment->fresh()->getRawOriginal();
        $originalEnrollment = $enrollment->fresh()->getRawOriginal();
        $student->assignRole('cashier');
        $this->post($this->promoteRoute($student), ['graduation_year' => 2026])->assertSessionHas('success');
        $this->assertTrue($student->fresh()->hasAllRoles(['alumni', 'cashier']));
        $this->assertDatabaseHas('audit_logs', ['action' => 'academic_record.promoted']);
        $this->assertSame($originalPayment, $payment->fresh()->getRawOriginal());
        $this->assertSame($originalEnrollment, $enrollment->fresh()->getRawOriginal());
        $this->post($this->promoteRoute($student), ['graduation_year' => 2025])->assertSessionHas('error');
        $this->assertSame(2026, $student->studentProfile()->first()->graduation_year);
    }

    public function test_missing_or_already_alumni_profile_cannot_be_promoted(): void
    {
        $this->actingAs($this->makeUserWithRole('registrar'));
        $student = $this->makeUserWithRole('student');
        Enrollment::factory()->paid()->create(['user_id' => $student->id]);
        $this->post($this->promoteRoute($student), ['graduation_year' => 2026])->assertSessionHasErrors('promotion');
        $this->assertDatabaseMissing('student_profiles', ['user_id' => $student->id]);
        StudentProfile::create(['user_id' => $student->id, 'student_number' => 'ALREADY-ALUMNI', 'academic_status' => 'alumni']);
        $this->post($this->promoteRoute($student), ['graduation_year' => 2026])->assertSessionHasErrors('promotion');
        $this->assertTrue($student->fresh()->hasRole('student'));
    }

    public function test_audit_failure_rolls_back_profile_and_roles(): void
    {
        $this->actingAs($this->makeUserWithRole('registrar'));
        $student = $this->paidStudentWithProfile();
        $this->withoutExceptionHandling();
        $event = 'eloquent.creating: '.\App\Models\AuditLog::class;
        \Illuminate\Support\Facades\Event::listen($event, function ($audit) {
            if ($audit->action === 'academic_record.promoted') throw new \RuntimeException('Audit unavailable');
        });
        try {
            try {
                $this->post($this->promoteRoute($student), ['graduation_year' => 2026]);
                $this->fail('Expected audit failure');
            } catch (\RuntimeException $exception) {
                $this->assertSame('Audit unavailable', $exception->getMessage());
            }
        } finally {
            \Illuminate\Support\Facades\Event::forget($event);
        }
        $this->assertTrue($student->fresh()->hasRole('student'));
        $this->assertFalse($student->fresh()->hasRole('alumni'));
        $this->assertSame('active', $student->studentProfile()->first()->academic_status);
        $this->assertNull($student->studentProfile()->first()->graduation_year);
    }

    // ── happy path ────────────────────────────────────────────────────────

    #[\PHPUnit\Framework\Attributes\Test]
    public function registrar_can_promote_a_paid_student_to_alumni()
    {
        $registrar = $this->makeUserWithRole('registrar');
        $student   = $this->paidStudentWithProfile();

        $response = $this->actingAs($registrar)
            ->post($this->promoteRoute($student), ['graduation_year' => 2026]);

        $response->assertRedirect(route('registrar.students.show', ['student' => $student->studentProfile()->first(), 'promotion_complete' => 1]));
        $response->assertSessionHas('success');

        // Role must have flipped
        $student->refresh();
        $this->assertTrue($student->hasRole('alumni'));
        $this->assertFalse($student->hasRole('student'));

        // graduation_year persisted
        $profile = StudentProfile::where('user_id', $student->id)->first();
        $this->assertNotNull($profile);
        $this->assertSame(2026, $profile->graduation_year);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function admin_can_also_promote_a_student_to_alumni()
    {
        $admin   = $this->makeUserWithRole('admin');
        $student = $this->paidStudentWithProfile();

        $this->actingAs($admin)
            ->post($this->promoteRoute($student), ['graduation_year' => 2025])
            ->assertRedirect(route('registrar.students.show', ['student' => $student->studentProfile()->first(), 'promotion_complete' => 1]))
            ->assertSessionHas('success');

        $student->refresh();
        $this->assertTrue($student->hasRole('alumni'));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function graduation_year_is_stored_on_existing_student_profile()
    {
        $registrar = $this->makeUserWithRole('registrar');
        $student   = $this->paidStudentWithProfile();

        $this->actingAs($registrar)
            ->post($this->promoteRoute($student), ['graduation_year' => 2027]);

        $profile = StudentProfile::where('user_id', $student->id)->first();
        $this->assertSame(2027, $profile->graduation_year);
    }

    // ── validation ────────────────────────────────────────────────────────

    #[\PHPUnit\Framework\Attributes\Test]
    public function graduation_year_is_required()
    {
        $registrar = $this->makeUserWithRole('registrar');
        $student   = $this->paidStudentWithProfile();

        $this->actingAs($registrar)
            ->post($this->promoteRoute($student), [])
            ->assertSessionHasErrors('graduation_year');

        // Role unchanged
        $student->refresh();
        $this->assertTrue($student->hasRole('student'));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function graduation_year_must_be_an_integer()
    {
        $registrar = $this->makeUserWithRole('registrar');
        $student   = $this->paidStudentWithProfile();

        $this->actingAs($registrar)
            ->post($this->promoteRoute($student), ['graduation_year' => 'twenty-twenty-six'])
            ->assertSessionHasErrors('graduation_year');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function graduation_year_cannot_be_before_1990()
    {
        $registrar = $this->makeUserWithRole('registrar');
        $student   = $this->paidStudentWithProfile();

        $this->actingAs($registrar)
            ->post($this->promoteRoute($student), ['graduation_year' => 1989])
            ->assertSessionHasErrors('graduation_year');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function graduation_year_cannot_be_more_than_one_year_in_the_future()
    {
        $registrar = $this->makeUserWithRole('registrar');
        $student   = $this->paidStudentWithProfile();

        $this->actingAs($registrar)
            ->post($this->promoteRoute($student), ['graduation_year' => date('Y') + 2])
            ->assertSessionHasErrors('graduation_year');
    }

    // ── role guard ────────────────────────────────────────────────────────

    #[\PHPUnit\Framework\Attributes\Test]
    public function cannot_promote_a_user_who_is_already_alumni()
    {
        $registrar = $this->makeUserWithRole('registrar');
        $alumni    = $this->makeUserWithRole('alumni');

        $response = $this->actingAs($registrar)
            ->post($this->promoteRoute($alumni), ['graduation_year' => 2026]);

        $response->assertRedirect();
        $response->assertSessionHas('error');

        // Still alumni, not broken
        $alumni->refresh();
        $this->assertTrue($alumni->hasRole('alumni'));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function cannot_promote_a_cashier_or_registrar_via_this_endpoint()
    {
        $registrar = $this->makeUserWithRole('registrar');
        $cashier   = $this->makeUserWithRole('cashier');

        $response = $this->actingAs($registrar)
            ->post($this->promoteRoute($cashier), ['graduation_year' => 2026]);

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $cashier->refresh();
        $this->assertTrue($cashier->hasRole('cashier'));
        $this->assertFalse($cashier->hasRole('alumni'));
    }

    // ── access control ────────────────────────────────────────────────────

    #[\PHPUnit\Framework\Attributes\Test]
    public function a_student_cannot_access_the_promote_endpoint()
    {
        $actor   = $this->makeUserWithRole('student');
        $student = $this->paidStudentWithProfile();

        $this->actingAs($actor)
            ->post($this->promoteRoute($student), ['graduation_year' => 2026])
            ->assertForbidden();

        $student->refresh();
        $this->assertTrue($student->hasRole('student'));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function a_cashier_cannot_access_the_promote_endpoint()
    {
        $cashier = $this->makeUserWithRole('cashier');
        $student = $this->paidStudentWithProfile();

        $this->actingAs($cashier)
            ->post($this->promoteRoute($student), ['graduation_year' => 2026])
            ->assertForbidden();
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function unauthenticated_users_are_redirected_to_login()
    {
        $student = $this->paidStudentWithProfile();

        $this->post($this->promoteRoute($student), ['graduation_year' => 2026])
            ->assertRedirect(route('login'));
    }
}
