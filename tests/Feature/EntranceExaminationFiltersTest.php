<?php

namespace Tests\Feature;

use App\Models\AdmissionCase;
use App\Models\Application;
use App\Models\EntranceExaminationAttempt;
use App\Models\EntranceExaminationBooking;
use App\Models\EntranceExaminationSession;
use App\Models\Program;
use Database\Seeders\EntranceExaminationPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\SeedsRoles;
use Tests\TestCase;

class EntranceExaminationFiltersTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    public function test_filters_combine_and_result_stages_are_exclusive(): void
    {
        $this->seedRoles();
        $this->seed(EntranceExaminationPermissionSeeder::class);
        $staff = $this->makeUserWithRole('registrar', ['status' => 'active']);
        $this->actingAs($staff);
        $bookings = [];
        foreach (['2026-12-15', '2026-12-16'] as $index => $date) {
            $program = Program::factory()->create();
            $application = Application::create(['reference_no' => 'FILTER-APP-'.$index, 'program_id' => $program->id,
                'first_name' => 'Filter', 'last_name' => 'Applicant', 'email' => 'filter'.$index.'@example.test',
                'academic_status' => 'new_student', 'status' => 'under_review']);
            $case = AdmissionCase::create(['application_id' => $application->id, 'program_id' => $program->id,
                'school_year' => '2026-2027', 'semester' => 2, 'classification' => 'new_student', 'policy_key' => 'test',
                'policy_version' => '1', 'policy_snapshot' => [], 'status' => 'confirmed']);
            $session = EntranceExaminationSession::create(['school_year' => '2026-2027', 'semester' => 2,
                'program_id' => $program->id, 'date' => $date, 'start_time' => '09:00', 'end_time' => '10:00',
                'venue' => 'Test room', 'capacity' => 10, 'status' => 'published', 'created_by' => $staff->id]);
            $bookings[] = EntranceExaminationBooking::create(['admission_case_id' => $case->id,
                'session_id' => $session->id, 'reference' => 'FILTER-BOOK-'.$index, 'status' => $index ? 'pending' : 'completed']);
        }
        $url = route('staff.examinations.index');
        $ids = fn ($response) => $response->assertOk()->viewData('bookings')->pluck('id')->all();
        $first = $bookings[0];
        $filters = ['search' => 'Filter Applicant', 'session' => $first->session_id, 'status' => 'completed',
            'program_id' => $first->admissionCase->program_id, 'from' => '2026-12-15', 'to' => '2026-12-15', 'result_stage' => 'awaiting'];
        $this->assertSame([$first->id], $ids($this->get($url.'?'.http_build_query($filters))));
        foreach (['status' => 'pending', 'program_id' => $bookings[1]->admissionCase->program_id, 'from' => '2026-12-16'] as $key => $value) {
            $mismatch = array_replace($filters, [$key => $value, 'to' => '2026-12-17']);
            $this->assertSame([], $ids($this->get($url.'?'.http_build_query($mismatch))));
        }
        $this->assertSame([$bookings[1]->id], $ids($this->get($url.'?from=2026-12-16')));
        $this->assertSame([$first->id], $ids($this->get($url.'?to=2026-12-15')));
        $attempt = EntranceExaminationAttempt::create(['admission_case_id' => $first->admission_case_id,
            'booking_id' => $first->id, 'attempt_number' => 1]);
        $this->assertSame([$first->id], $ids($this->get($url.'?'.http_build_query($filters))));
        foreach (['draft' => 'recorded_at', 'verified' => 'verified_at', 'released' => 'released_at', 'revoked' => 'revoked_at'] as $stage => $column) {
            $attempt->update([$column => now()]);
            foreach (['awaiting', 'draft', 'verified', 'released', 'revoked'] as $selected) {
                $query = ['session' => $first->session_id, 'result_stage' => $selected];
                $this->assertSame($selected === $stage ? [$first->id] : [], $ids($this->get($url.'?'.http_build_query($query))));
            }
        }
        foreach ([['status' => 'unknown'], ['result_stage' => 'unknown'], ['program_id' => 999999],
            ['from' => 'bad-date'], ['from' => '2026-12-16', 'to' => '2026-12-15']] as $invalid) {
            $this->getJson($url.'?'.http_build_query($invalid))->assertUnprocessable();
        }
    }
}
