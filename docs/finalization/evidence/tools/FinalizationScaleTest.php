<?php

namespace Tests\Browser;

use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\SeedsRoles;
use Tests\TestCase;

class FinalizationScaleTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    public function test_characterize_large_synthetic_enrollment_pdf(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('dtc_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
        $this->seedRoles();
        $admin = $this->makeUserWithRole('admin');
        $program = Program::factory()->create();
        $subject = CourseSubject::factory()->create(['program_id' => $program->id]);
        $started = hrtime(true);
        // Rejected unpaid records reserve no seats and create no collections.
        Enrollment::factory()->count(2001)->create([
            'user_id' => User::factory(), 'program_id' => $program->id,
            'subject_ids' => [$subject->id], 'school_year' => '2026-2027',
            'status' => 'rejected', 'is_paid' => false,
        ]);
        $this->assertDatabaseCount('enrollments', 2001);
        $output = dirname(__DIR__).'/large-enrollment-pdf.json';
        $metrics = ['records' => 2001, 'fixture_ms' => (hrtime(true) - $started) / 1e6,
            'memory_limit' => ini_get('memory_limit'), 'phase' => 'request started',
            'scope' => 'Local PHP application kernel, synthetic rejected archive; not load/soak, browser, accessible-PDF or institutional capacity acceptance.'];
        file_put_contents($output, json_encode($metrics, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        $completed = false;
        $reserve = str_repeat('x', 1024 * 1024);
        register_shutdown_function(function () use (&$completed, &$reserve, &$metrics, $output) {
            if ($completed) {
                return;
            }
            $reserve = null;
            $last = error_get_last();
            $metrics['phase'] = 'process ended before response completed';
            $metrics['fatal_error_type'] = $last['type'] ?? null;
            $metrics['memory_exhausted'] = str_contains($last['message'] ?? '', 'Allowed memory size');
            file_put_contents($output, json_encode($metrics, JSON_PRETTY_PRINT));
        });
        DB::enableQueryLog();
        memory_reset_peak_usage();
        $started = hrtime(true);
        $response = $this->actingAs($admin)->get(route('admin.reports.enrollment'));
        $metrics += ['response_ms' => (hrtime(true) - $started) / 1e6,
            'query_count' => count(DB::getQueryLog()), 'peak_allocated_bytes' => memory_get_peak_usage(true),
            'status' => $response->getStatusCode(), 'body_bytes' => strlen($response->getContent()),
            'pdf_signature' => str_starts_with($response->getContent(), '%PDF-'),
            'pdf_page_objects' => preg_match_all('~/Type\s*/Page\b~', $response->getContent()),
        ];
        DB::disableQueryLog();
        $metrics['phase'] = 'response completed';
        file_put_contents($output, json_encode($metrics, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        $completed = true;
        $reserve = null;
        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertTrue($metrics['pdf_signature']);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        file_put_contents(dirname(__DIR__).'/large-enrollment-synthetic.pdf', $response->getContent());
    }
}
