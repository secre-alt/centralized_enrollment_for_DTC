<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\StudentProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\SeedsRoles;
use Tests\TestCase;

class PromotionReviewFlowTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    private function candidate(): array
    {
        $student = $this->makeUserWithRole('student');
        $enrollment = Enrollment::factory()->paid()->create(['user_id' => $student->id]);
        $profile = StudentProfile::create(['user_id' => $student->id, 'student_number' => 'FLOW-'.$student->id,
            'first_name' => 'Candidate', 'last_name' => 'Review', 'program_id' => $enrollment->program_id]);
        return [$student, $enrollment, $profile];
    }

    private function fixture(string $name, string $html): void
    {
        $directory = storage_path('framework/testing');
        if (!is_dir($directory)) mkdir($directory, 0755, true);
        file_put_contents($directory.'/'.$name.'.html', $html);
    }

    public function test_both_staff_roles_get_promotion_context_without_changing_ordinary_review(): void
    {
        [$student, $enrollment, $profile] = $this->candidate();
        $filters = ['q' => 'Candidate', 'per_page' => '5', 'page' => '2', 'school_year' => '2025-2026'];
        foreach (['registrar', 'admin'] as $role) {
            $this->actingAs($this->makeUserWithRole($role));
            $review = $this->get(route('registrar.enrollments.show', ['enrollment' => $enrollment, 'promotion' => 1, 'candidates' => $filters]));
            $review->assertOk()->assertSee('Review alumni promotion')->assertSee('Back to candidates')
                ->assertSee($profile->student_number)->assertSee('Graduation eligibility: Registrar verification required')
                ->assertSee($enrollment->school_year)->assertSee('name="candidates[page]" value="2"', false)
                ->assertSee('Supporting enrollment details')->assertDontSee('data-dismiss="modal"', false);
            $this->fixture('promotion-review-'.$role, $review->getContent());
            $dom = new \DOMDocument();
            $previous = libxml_use_internal_errors(true);
            $dom->loadHTML($review->getContent());
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
            $xpath = new \DOMXPath($dom);
            $this->assertSame(1, $xpath->query('//a[@href="'.route('registrar.students.index').'"][contains(concat(" ",normalize-space(@class)," ")," active ")]')->length);
            $this->assertSame(0, $xpath->query('//a[@href="'.route('registrar.enrollments.index').'"][contains(concat(" ",normalize-space(@class)," ")," active ")]')->length);
            $this->get(route('registrar.enrollments.show', $enrollment))->assertOk()->assertSee('Review Enrollment')
                ->assertDontSee('id="promotion-review-form"', false);
            $directory = $this->get(route('registrar.students.index', ['promotion_eligible' => 1, 'q' => 'Candidate', 'per_page' => 5]));
            $directory->assertOk()->assertSee('1 review candidate')->assertSee('promotion=1', false)->assertDontSee('id="year"', false);
            $this->fixture('promotion-candidates-'.$role, $directory->getContent());
        }
    }

    public function test_return_filters_are_whitelisted_and_success_opens_the_alumni_record(): void
    {
        [$student, $enrollment, $profile] = $this->candidate();
        $this->actingAs($this->makeUserWithRole('registrar'));
        $filters = ['q' => 'Candidate', 'page' => '2', 'per_page' => '5'];
        $requestFilters = $filters + ['return_url' => 'https://untrusted.example', 'type' => 'alumni', 'program_id' => ['invalid']];
        $this->get(route('registrar.enrollments.show', ['enrollment' => $enrollment, 'promotion' => 1, 'candidates' => $requestFilters]))
            ->assertOk()->assertDontSee('untrusted.example')->assertDontSee('name="candidates[program_id]"', false);
        $response = $this->post(route('registrar.students.promote-alumni', $student), ['graduation_year' => 2026, 'candidates' => $requestFilters]);
        $destination = route('registrar.students.show', ['student' => $profile, 'candidates' => $filters, 'promotion_complete' => 1]);
        $response->assertSessionHas('success')->assertRedirect($destination);
        $this->get($destination)->assertOk()->assertSee('Back to candidates')->assertSee('2026')->assertSee('Portal role: Alumni');
    }

    public function test_invalid_year_returns_to_review_with_selection_and_context_retained(): void
    {
        [$student, $enrollment] = $this->candidate();
        $this->actingAs($this->makeUserWithRole('registrar'));
        $reviewUrl = route('registrar.enrollments.show', ['enrollment' => $enrollment, 'promotion' => 1, 'candidates' => ['page' => '2']]);
        $this->from($reviewUrl)->post(route('registrar.students.promote-alumni', $student), ['graduation_year' => 1989, 'candidates' => ['page' => '2']])
            ->assertRedirect($reviewUrl)->assertSessionHasErrors('graduation_year')->assertSessionHasInput('graduation_year', 1989);
        $this->get($reviewUrl)->assertOk()->assertSee('name="candidates[page]" value="2"', false);
        $this->withSession(['_old_input' => ['graduation_year' => '2025']])->get($reviewUrl)
            ->assertOk()->assertSee('value="2025" selected', false);
        $enrollment->update(['is_paid' => false]);
        $this->get($reviewUrl)->assertOk()->assertSee('no longer available for promotion review')->assertDontSee('data-promotion-form', false);
    }
}
