<?php

namespace Tests\Browser;

use App\Models\Enrollment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\SeedsRoles;
use Tests\TestCase;

// Audit-only evidence for the endpoint the HTML browser probe could not inspect.
class FinalizationPdfTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    public function test_enrollment_report_is_an_authorized_private_pdf(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('dtc_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
        $this->seedRoles();
        Enrollment::factory()->create();
        $url = route('admin.reports.enrollment');
        $this->actingAs($this->makeUserWithRole('student'))->get($url)->assertForbidden();
        $response = $this->actingAs($this->makeUserWithRole('admin'))->get($url);
        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
        $directory = dirname(__DIR__);
        file_put_contents($directory.'/admin-enrollment-synthetic.pdf', $response->getContent());
        file_put_contents($directory.'/admin-enrollment-pdf.json', json_encode([
            'status' => $response->getStatusCode(),
            'content_type' => $response->headers->get('Content-Type'),
            'cache_control' => $response->headers->get('Cache-Control'),
            'bytes' => strlen($response->getContent()),
            'sha256' => hash('sha256', $response->getContent()),
            'scope' => 'One synthetic enrollment, application HTTP kernel; not browser/AT or large-report acceptance.',
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    }
}
