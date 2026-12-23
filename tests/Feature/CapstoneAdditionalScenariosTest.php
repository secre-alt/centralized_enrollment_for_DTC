<?php

namespace Tests\Feature;

use App\Models\DocumentRequest;
use App\Models\StudentProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\SeedsRoles;
use Tests\TestCase;

class CapstoneAdditionalScenariosTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_missing_document_purpose_creates_no_request(): void
    {
        $this->actingAs($this->makeUserWithRole('student'))->post(route('portal.documents.store'), [
            'document_type' => 'tor', 'copies' => 1, 'payment_method' => 'walk_in',
        ])->assertSessionHasErrors('purpose');
        $this->assertDatabaseCount(DocumentRequest::class, 0);
    }

    public function test_student_cannot_modify_academic_record(): void
    {
        $record = StudentProfile::create(['student_number' => 'QA-101', 'academic_status' => 'active',
            'enrolled_ay' => '2025-2026', 'first_name' => 'Ana', 'last_name' => 'Santos']);
        $before = $record->fresh()->getRawOriginal();
        $this->actingAs($this->makeUserWithRole('student'))
            ->putJson(route('registrar.students.update', $record), ['first_name' => 'Changed'])->assertForbidden();
        $this->assertSame($before, $record->fresh()->getRawOriginal());
    }

    public function test_admin_dashboard_counts_and_student_boundary(): void
    {
        $student = $this->makeUserWithRole('student');
        $this->makeUserWithRole('alumni');
        $this->actingAs($this->makeUserWithRole('admin'))->get(route('admin.dashboard'))->assertOk()
            ->assertViewHas('totalStudents', 1)->assertViewHas('totalAlumni', 1);
        $this->actingAs($student)->getJson(route('admin.dashboard'))->assertForbidden();
    }
}
