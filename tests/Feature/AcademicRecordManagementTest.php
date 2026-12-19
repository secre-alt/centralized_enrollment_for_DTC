<?php

namespace Tests\Feature;

use App\Models\AcademicImportBatch;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\DocumentRequest;
use App\Models\Enrollment;
use App\Models\Setting;
use App\Models\StudentProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Tests\SeedsRoles;
use Tests\TestCase;

class AcademicRecordManagementTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    private function staff(string $role)
    {
        return $this->makeUserWithRole($role);
    }

    private function recordPayload(): array
    {
        return ['student_number' => 'GAP-1001', 'first_name' => 'Ana', 'last_name' => 'Santos',
            'academic_status' => 'active', 'email' => 'ana@example.test', 'enrolled_ay' => '2025-2026'];
    }

    public function test_linked_legacy_record_can_save_without_guessing_names_and_protects_original_year(): void
    {
        $owner = $this->makeUserWithRole('student');
        $record = StudentProfile::create(['user_id' => $owner->id, 'student_number' => 'LEGACY-EDIT', 'academic_status' => 'active', 'enrolled_ay' => '2025-2026']);
        $this->actingAs($this->staff('registrar'));
        $html = $this->get(route('registrar.students.edit', $record))->assertOk()
            ->assertSee('Back to record')->assertSee($owner->name)->assertSee('Profile year level')
            ->assertSee('Academic contact email is read-only here.')->getContent();
        $directory = storage_path('framework/testing');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
        file_put_contents($directory.'/academic-record-edit.html', $html);
        $payload = ['student_number' => $record->student_number, 'academic_status' => 'active', 'email' => null,
            'first_name' => null, 'last_name' => null, 'year_level' => 2, 'enrolled_ay' => '2025-2026'];
        $this->put(route('registrar.students.update', $record), $payload)->assertSessionHasNoErrors()->assertRedirect(route('registrar.students.show', $record));
        $this->assertNull($record->fresh()->first_name);
        $this->assertSame($owner->name, $owner->fresh()->name);
        $audit = AuditLog::where('action', 'academic_record.updated')->latest('id')->firstOrFail();
        // Native JSON object key order differs between MySQL and MariaDB.
        $yearChange = $audit->metadata['changes']['year_level'];
        ksort($yearChange);
        $this->assertSame(['after' => 2, 'before' => null], $yearChange);
        foreach ([['enrolled_ay', '2026-2027'], ['academic_status', 'inactive'], ['email', 'changed@example.test']] as [$field, $value]) {
            $this->put(route('registrar.students.update', $record), array_replace($payload, [$field => $value]))->assertSessionHasErrors($field);
        }
        $this->assertSame('2025-2026', $record->fresh()->enrolled_ay);
        $this->withSession(['_old_input' => ['student_number' => 'CHANGED-NUMBER', 'email' => 'changed@example.test', 'enrolled_ay' => '2026-2027', 'academic_status' => 'inactive']])
            ->get(route('registrar.students.edit', $record))->assertOk()
            ->assertDontSee('value="CHANGED-NUMBER"', false)
            ->assertDontSee('value="changed@example.test"', false)
            ->assertDontSee('value="2026-2027"', false)
            ->assertSee('name="academic_status" value="active"', false);
    }

    public function test_approved_application_names_are_used_without_overwriting_existing_parts(): void
    {
        $owner = $this->makeUserWithRole('student');
        $enrollment = Enrollment::factory()->create(['user_id' => $owner->id]);
        Application::create(['reference_no' => 'APP-EDIT-NAMES', 'program_id' => $enrollment->program_id,
            'user_id' => $owner->id, 'status' => 'approved', 'first_name' => 'Ana', 'last_name' => 'Santos', 'email' => $owner->email]);
        StudentProfile::createForEnrollmentIfMissing($owner, $enrollment);
        $record = $owner->studentProfile()->firstOrFail();
        $this->assertSame('Ana', $record->first_name);
        $this->assertSame('Santos', $record->last_name);
        $record->update(['first_name' => 'Maria', 'last_name' => null]);
        $this->actingAs($this->staff('admin'))->get(route('registrar.students.edit', $record))
            ->assertOk()->assertSee('value="Maria"', false)->assertSee('value="Santos"', false);
        $this->assertNull($record->fresh()->last_name);
    }

    public function test_record_overview_and_histories_render_for_both_staff_roles(): void
    {
        foreach (['registrar', 'admin'] as $role) {
            $record = StudentProfile::create(array_replace($this->recordPayload(), ['student_number' => 'LAYOUT-'.$role]));
            $this->actingAs($this->staff($role));
            $empty = $this->get(route('registrar.students.show', $record))->assertOk()
                ->assertSee('Ana Santos')->assertSee('No portal account')
                ->assertSee('No enrollments yet.')->assertSee('No document requests yet.');
            $directory = storage_path('framework/testing');
            if (! is_dir($directory)) {
                mkdir($directory, 0755, true);
            }
            file_put_contents($directory.'/academic-record-'.$role.'-empty.html', $empty->getContent());
            $owner = $this->makeUserWithRole('student');
            $record->update(['user_id' => $owner->id]);
            Enrollment::factory()->create(['user_id' => $owner->id, 'status' => 'approved']);
            DocumentRequest::create(['user_id' => $owner->id, 'document_type' => 'certification',
                'copies' => 1, 'fee' => 0, 'status' => 'submitted']);
            $populated = $this->get(route('registrar.students.show', $record))->assertOk()
                ->assertSee('Approved')->assertSee('Certification')->assertSee('Submitted')
                ->assertDontSee('No enrollments yet.')->assertDontSee('No document requests yet.');
            file_put_contents($directory.'/academic-record-'.$role.'-populated.html', $populated->getContent());
        }
    }

    public function test_record_details_are_denied_to_non_academic_staff_and_requesters(): void
    {
        $record = StudentProfile::create($this->recordPayload());
        foreach (['cashier', 'student', 'alumni', 'new_applicant'] as $role) {
            $this->actingAs($this->makeUserWithRole($role))->get(route('registrar.students.show', $record))->assertForbidden();
        }
    }

    public function test_alumni_promotion_filter_shows_only_student_accounts_with_approved_paid_enrollments(): void
    {
        $eligible = $this->makeUserWithRole('student');
        $eligibleRecord = StudentProfile::create(array_replace($this->recordPayload(), ['student_number' => 'PROMO-ELIGIBLE', 'user_id' => $eligible->id]));
        $eligibleEnrollment = Enrollment::factory()->paid()->create(['user_id' => $eligible->id]);

        $unpaid = $this->makeUserWithRole('student');
        StudentProfile::create(array_replace($this->recordPayload(), ['student_number' => 'PROMO-UNPAID', 'user_id' => $unpaid->id]));
        Enrollment::factory()->create(['user_id' => $unpaid->id]);

        $noPortalAccount = StudentProfile::create(array_replace($this->recordPayload(), ['student_number' => 'PROMO-UNLINKED']));
        $pending = $this->makeUserWithRole('student');
        StudentProfile::create(array_replace($this->recordPayload(), ['student_number' => 'PROMO-PENDING', 'user_id' => $pending->id]));
        Enrollment::factory()->create(['user_id' => $pending->id, 'status' => 'pending', 'is_paid' => true]);
        $dualRole = $this->makeUserWithRole('student');
        $dualRole->assignRole('alumni');
        StudentProfile::create(array_replace($this->recordPayload(), ['student_number' => 'PROMO-DUAL', 'user_id' => $dualRole->id]));
        Enrollment::factory()->paid()->create(['user_id' => $dualRole->id]);

        $this->actingAs($this->staff('registrar'))
            ->get(route('registrar.students.index', ['promotion_eligible' => 1]))
            ->assertOk()
            ->assertSee($eligibleRecord->student_number)
            ->assertSee('Review promotion')
            ->assertSee(route('registrar.enrollments.show', $eligibleEnrollment))
            ->assertDontSee('PROMO-UNPAID')
            ->assertDontSee('PROMO-PENDING')
            ->assertDontSee('PROMO-DUAL')
            ->assertSee('does not establish graduation eligibility')
            ->assertDontSee($noPortalAccount->student_number);
    }

    public function test_school_year_order_is_enforced_on_creation_and_update(): void
    {
        $this->actingAs($this->staff('registrar'));
        $payload = $this->recordPayload();
        foreach (['2026-2025', '2026-2026'] as $year) {
            $this->post(route('registrar.students.store'), array_replace($payload, ['enrolled_ay' => $year]))
                ->assertSessionHasErrors('enrolled_ay');
        }
        $this->assertDatabaseMissing('student_profiles', ['student_number' => 'GAP-1001']);
        $this->post(route('registrar.students.store'), $payload)->assertSessionHasNoErrors();
        $record = StudentProfile::where('student_number', 'GAP-1001')->firstOrFail();
        $this->put(route('registrar.students.update', $record), array_replace($payload, ['enrolled_ay' => '2027-2026']))
            ->assertSessionHasErrors('enrolled_ay');
        $this->assertSame('2025-2026', $record->fresh()->enrolled_ay);
    }

    public function test_year_level_accepts_only_optional_whole_numbers_within_supported_range(): void
    {
        $this->actingAs($this->staff('registrar'));
        $payload = $this->recordPayload();
        foreach (['0', '5', '8', '1.5', 'first'] as $value) {
            $this->post(route('registrar.students.store'), array_replace($payload, [
                'student_number' => 'YEAR-'.str_replace(['.', ' '], '-', $value),
                'year_level' => $value,
            ]))->assertSessionHasErrors('year_level');
        }
        $this->assertSame(0, StudentProfile::where('student_number', 'like', 'YEAR-%')->count());

        foreach ([null, '1', '4'] as $index => $value) {
            $this->post(route('registrar.students.store'), array_replace($payload, [
                'student_number' => 'VALID-YEAR-'.$index,
                'year_level' => $value,
            ]))->assertSessionHasNoErrors();
        }
        $this->assertDatabaseHas('student_profiles', ['student_number' => 'VALID-YEAR-0', 'year_level' => null]);
        $this->assertDatabaseHas('student_profiles', ['student_number' => 'VALID-YEAR-1', 'year_level' => 1]);
        $this->assertDatabaseHas('student_profiles', ['student_number' => 'VALID-YEAR-2', 'year_level' => 4]);
    }

    public function test_stale_route_model_cannot_bypass_new_account_link_restrictions(): void
    {
        $this->actingAs($this->staff('registrar'));
        $payload = $this->recordPayload();
        $stale = StudentProfile::create($payload);
        $owner = $this->makeUserWithRole('student');
        StudentProfile::whereKey($stale->id)->update(['user_id' => $owner->id]);
        Route::bind('student', fn () => $stale);
        foreach ([['email', 'other@example.test'], ['academic_status', 'alumni']] as [$field, $value]) {
            $this->put(route('registrar.students.update', $stale), array_replace($payload, [$field => $value]))
                ->assertSessionHasErrors($field);
        }
        $record = $stale->fresh();
        $this->assertSame($owner->id, $record->user_id);
        $this->assertSame('active', $record->academic_status);
        $this->assertSame('ana@example.test', $record->email);
    }

    public function test_audit_failure_rolls_back_record_creation_and_update(): void
    {
        $this->actingAs($this->staff('registrar'));
        $this->withoutExceptionHandling();
        $payload = $this->recordPayload();
        $record = StudentProfile::create(array_replace($payload, ['student_number' => 'EXISTING-1001']));
        $event = 'eloquent.creating: '.AuditLog::class;
        Event::listen($event, function ($audit) {
            if (str_starts_with($audit->action, 'academic_record.')) {
                throw new \RuntimeException('Simulated audit failure');
            }
        });
        try {
            foreach (['create', 'update'] as $operation) {
                try {
                    if ($operation === 'create') {
                        $this->post(route('registrar.students.store'), $payload);
                    } else {
                        $this->put(route('registrar.students.update', $record), array_replace($payload, ['student_number' => $record->student_number, 'first_name' => 'Changed']));
                    }
                    $this->fail('Expected audit failure');
                } catch (\RuntimeException $exception) {
                    $this->assertSame('Simulated audit failure', $exception->getMessage());
                }
            }
        } finally {
            Event::forget($event);
        }
        $this->assertDatabaseMissing('student_profiles', ['student_number' => 'GAP-1001']);
        $this->assertSame('Ana', $record->fresh()->first_name);
        $this->assertSame(0, AuditLog::where('action', 'like', 'academic_record.%')->count());
    }

    public function test_record_type_and_academic_status_must_agree(): void
    {
        $this->actingAs($this->staff('registrar'));
        foreach ([['alumni', 'active'], ['students', 'alumni']] as [$type, $status]) {
            $this->post(route('registrar.students.store'), [
                'student_number' => 'TYPE-CHECK', 'first_name' => 'Ana', 'last_name' => 'Santos',
                'record_type' => $type, 'academic_status' => $status,
            ])->assertSessionHasErrors('academic_status');
        }
        $this->assertDatabaseMissing('student_profiles', ['student_number' => 'TYPE-CHECK']);
    }

    public function test_alumni_graduation_fields_are_optional_but_must_agree_when_both_are_provided(): void
    {
        $this->actingAs($this->staff('registrar'));
        $payload = ['student_number' => 'ALUMNI-CHECK', 'first_name' => 'Ana', 'last_name' => 'Santos', 'record_type' => 'alumni', 'academic_status' => 'alumni'];
        $this->post(route('registrar.students.store'), $payload + ['graduation_year' => 2020, 'graduation_date' => '2021-04-01'])
            ->assertSessionHasErrors('graduation_date');
        $this->assertDatabaseMissing('student_profiles', ['student_number' => 'ALUMNI-CHECK']);
        $this->post(route('registrar.students.store'), $payload)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('student_profiles', ['student_number' => 'ALUMNI-CHECK', 'academic_status' => 'alumni', 'user_id' => null]);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_record_forms_render_the_correct_initial_fields_for_student_and_alumni(): void
    {
        $this->actingAs($this->staff('registrar'));
        foreach (['students', 'alumni'] as $type) {
            $response = $this->get(route('registrar.students.create', ['type' => $type]))->assertOk()
                ->assertSee('Personal details')->assertSee('Academic details')->assertSee('data-academic-record-form', false);
            $hiddenFields = $type === 'students' ? 'data-alumni-fields' : 'data-student-fields';
            $this->assertMatchesRegularExpression('/'.$hiddenFields.'\s+hidden disabled/', $response->getContent());
        }
    }

    public function test_registrar_can_create_account_free_academic_record(): void
    {
        $registrar = $this->staff('registrar');
        $this->actingAs($registrar)->post(route('registrar.students.store'), [
            'student_number' => 'DTC-1001', 'first_name' => 'Ana', 'last_name' => 'Santos', 'academic_status' => 'active',
        ])->assertRedirect();

        $record = StudentProfile::where('student_number', 'DTC-1001')->firstOrFail();
        $this->assertDatabaseHas('student_profiles', ['student_number' => 'DTC-1001', 'user_id' => null, 'first_name' => 'Ana']);
        $this->assertDatabaseCount('users', 1);
        $this->actingAs($registrar)->get(route('registrar.students.index'))->assertOk();
        $this->actingAs($registrar)->get(route('registrar.students.show', $record))
            ->assertOk()
            ->assertSee('record-academic-status', false)
            ->assertDontSee('Rows per page');
        $this->actingAs($registrar)->get(route('registrar.students.edit', $record))->assertOk();
    }

    public function test_academic_record_uses_the_portal_current_term_year_level(): void
    {
        $registrar = $this->staff('registrar');
        $student = $this->makeUserWithRole('student');
        Setting::set('current_school_year', '2026-2027');
        Setting::set('current_semester', '1st');
        $record = StudentProfile::create([
            'user_id' => $student->id,
            'student_number' => 'DTC-2002',
            'first_name' => 'Jose',
            'last_name' => 'Dela Cruz',
            'year_level' => 1,
            'academic_status' => 'active',
        ]);
        Enrollment::factory()->create([
            'user_id' => $student->id,
            'school_year' => '2025-2026',
            'semester' => 1,
            'year_level' => 4,
        ]);
        Enrollment::factory()->create([
            'user_id' => $student->id,
            'school_year' => '2026-2027',
            'semester' => 1,
            'year_level' => 3,
        ]);

        $this->actingAs($student)->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee('3rd Year');
        $this->actingAs($registrar)->get(route('registrar.students.show', $record))
            ->assertOk()
            ->assertSee('3rd Year')
            ->assertDontSee('1st Year');
    }

    public function test_cashier_cannot_open_academic_management(): void
    {
        $this->actingAs($this->staff('cashier'))->get(route('registrar.students.index'))->assertForbidden();
        $this->actingAs($this->staff('cashier'))->get(route('registrar.imports.index'))->assertForbidden();
    }

    public function test_csv_preview_does_not_write_until_confirmed_and_repeated_commit_is_blocked(): void
    {
        $registrar = $this->staff('registrar');
        $csv = "Student ID no.,First Name,Middle Name,Last Name,Suffix,Email,Program,Year Level,School Year\nDTC-2001,Jose,,Dela Cruz,,, ,2,2025-2026\n";
        $response = $this->actingAs($registrar)->post(route('registrar.imports.upload'), [
            'import_type' => 'students', 'file' => UploadedFile::fake()->createWithContent('students.csv', $csv),
        ]);
        $batch = AcademicImportBatch::firstOrFail();
        $response->assertRedirect(route('registrar.imports.show', $batch));
        $this->assertDatabaseMissing('student_profiles', ['student_number' => 'DTC-2001']);
        $this->actingAs($registrar)->get(route('registrar.imports.show', $batch))->assertOk();

        $this->actingAs($registrar)->post(route('registrar.imports.commit', $batch), ['confirm' => '1'])->assertRedirect();
        $this->assertDatabaseHas('student_profiles', ['student_number' => 'DTC-2001', 'user_id' => null]);
        $this->actingAs($registrar)->post(route('registrar.imports.commit', $batch), ['confirm' => '1'])->assertStatus(409);
        $this->assertSame(1, StudentProfile::where('student_number', 'DTC-2001')->count());
    }

    public function test_import_preview_paginates_every_row_and_shows_only_rows_ready_to_create(): void
    {
        $registrar = $this->staff('registrar');
        $csv = "Student ID no.,First Name,Middle Name,Last Name,Suffix,Email,Program,Year Level,School Year\n";
        for ($i = 1; $i <= 26; $i++) {
            $csv .= implode(',', ['DTC-PAGE-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT), 'Test', '', 'Student'.$i, '', '', '', '2', '2025-2026'])."\n";
        }

        $this->actingAs($registrar)->post(route('registrar.imports.upload'), [
            'import_type' => 'students', 'file' => UploadedFile::fake()->createWithContent('students.csv', $csv),
        ])->assertRedirect();
        $batch = AcademicImportBatch::firstOrFail();

        $this->actingAs($registrar)->get(route('registrar.imports.show', $batch))
            ->assertOk()->assertSee('Ready to create')->assertSee('Page 1 of 2')
            ->assertSee('DTC-PAGE-0025')->assertDontSee('DTC-PAGE-0026');
        $this->actingAs($registrar)->get(route('registrar.imports.show', [$batch, 'preview_page' => 2]))
            ->assertOk()->assertSee('Page 2 of 2')->assertSee('DTC-PAGE-0026');
        $this->assertDatabaseCount('student_profiles', 0);
    }

    public function test_duplicate_student_numbers_in_upload_are_marked_invalid_and_existing_rows_are_not_overwritten(): void
    {
        StudentProfile::create(['student_number' => 'DTC-3001', 'first_name' => 'Existing', 'last_name' => 'Person', 'academic_status' => 'active', 'admission_type' => 'imported']);
        $registrar = $this->staff('registrar');
        $csv = "Student ID no.,First Name,Middle Name,Last Name,Suffix,Email,Program,Year Level,School Year\nDTC-3001,Changed,,Person,,,,,\nDTC-3002,New,,Person,,,,,\nDTC-3002,Duplicate,,Person,,,,,\n";
        $this->actingAs($registrar)->post(route('registrar.imports.upload'), [
            'import_type' => 'students', 'file' => UploadedFile::fake()->createWithContent('rows.csv', $csv),
        ])->assertRedirect();
        $batch = AcademicImportBatch::firstOrFail();
        $this->assertSame(2, $batch->valid_rows);
        $this->assertSame(1, $batch->invalid_rows);
        $this->actingAs($registrar)->post(route('registrar.imports.commit', $batch), ['confirm' => '1']);
        $this->assertDatabaseHas('student_profiles', ['student_number' => 'DTC-3001', 'first_name' => 'Existing']);
        $this->assertDatabaseHas('student_profiles', ['student_number' => 'DTC-3002', 'first_name' => 'New']);
    }

    public function test_template_download_is_header_only_and_xlsx_is_rejected(): void
    {
        $registrar = $this->staff('registrar');
        $response = $this->actingAs($registrar)->get(route('registrar.imports.template', 'alumni'));
        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertSame(['Student ID no.', 'First Name', 'Middle Name', 'Last Name', 'Suffix', 'Email', 'Program Completed', 'Graduation Year', 'Graduation Date'], str_getcsv(trim($response->streamedContent())));

        $this->actingAs($registrar)->post(route('registrar.imports.upload'), [
            'import_type' => 'students', 'file' => UploadedFile::fake()->create('rows.xlsx', 2, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
        ])->assertSessionHasErrors('file');
    }

    public function test_invalid_headers_are_rejected_and_preview_can_be_cancelled(): void
    {
        $registrar = $this->staff('registrar');
        $this->actingAs($registrar)->post(route('registrar.imports.upload'), [
            'import_type' => 'students', 'file' => UploadedFile::fake()->createWithContent('wrong.csv', "Name,Student ID no.\nA,1\n"),
        ])->assertSessionHasErrors('file');

        $csv = "Student ID no.,First Name,Middle Name,Last Name,Suffix,Email,Program,Year Level,School Year\nDTC-4001,Lea,,Cruz,,,,,\n";
        $this->actingAs($registrar)->post(route('registrar.imports.upload'), [
            'import_type' => 'students', 'file' => UploadedFile::fake()->createWithContent('rows.csv', $csv),
        ])->assertRedirect();
        $batch = AcademicImportBatch::latest('id')->firstOrFail();
        $this->actingAs($registrar)->post(route('registrar.imports.cancel', $batch))->assertRedirect();
        $this->assertSame('cancelled', $batch->fresh()->status);
        $this->assertDatabaseMissing('student_profiles', ['student_number' => 'DTC-4001']);
    }
}
