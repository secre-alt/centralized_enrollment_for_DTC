<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Payment;
use App\Models\Program;
use App\Models\StudentProfile;
use App\Models\TimetableDraft;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\SeedsRoles;
use Tests\TestCase;

class PdfDownloadsTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    private function assertPdf($response): void
    {
        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_cashier_download_reuses_receipt_eligibility(): void
    {
        $this->seedRoles();
        $payment = Payment::factory()->create(['verified_at' => now()]);
        $url = route('cashier.payments.receipt.pdf', $payment->enrollment_id);
        $this->actingAs($this->makeUserWithRole('student'))->get($url)->assertForbidden();
        $this->actingAs($this->makeUserWithRole('cashier'));
        $this->assertPdf($this->get($url));
        $payment->update(['receipt_no' => null]);
        $this->get($url)->assertNotFound();
        $payment->update(['receipt_no' => 'TEST-OR', 'status' => 'pending']);
        $this->get($url)->assertNotFound();
    }

    public function test_academic_summary_and_saved_timetable_are_staff_only(): void
    {
        $this->seedRoles();
        $record = StudentProfile::create(['student_number' => 'PDF-1', 'first_name' => 'Pdf', 'last_name' => 'Record', 'academic_status' => 'active']);
        $admin = $this->makeUserWithRole('admin');
        $draft = TimetableDraft::create(['created_by' => $admin->id, 'program_id' => Program::factory()->create()->id, 'year_level' => 1, 'school_year' => '2026-2027', 'semester' => 1, 'group_code' => 'PDF-A', 'capacity' => 30, 'status' => 'draft', 'configuration' => [], 'proposals' => [], 'is_demo' => false]);
        $urls = [route('registrar.students.pdf', $record), route('admin.timetables.pdf', $draft)];
        $this->actingAs($this->makeUserWithRole('student'));
        foreach ($urls as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->actingAs($admin);
        foreach ($urls as $url) {
            $this->assertPdf($this->get($url));
        }
    }

    public function test_appointment_pdf_keeps_portal_ownership_with_secondary_staff_role(): void
    {
        $this->seedRoles();
        $owner = $this->makeUserWithRole('student');
        $owner->assignRole('registrar');
        $appointment = Appointment::factory()->create(['user_id' => $owner->id, 'status' => 'cancelled', 'visit_type' => 'consultation', 'document_type' => 'consultation',
            'appointment_service_id' => \App\Models\AppointmentService::where('slug', 'general-registrar-consultation')->sole()->id]);
        $url = route('portal.appointments.pdf', $appointment);
        $this->actingAs($this->makeUserWithRole('student'))->get($url)->assertNotFound();
        $this->actingAs($owner);
        $this->assertPdf($this->get($url));
        $other = Appointment::factory()->create();
        $this->get(route('portal.appointments.pdf', $other))->assertNotFound();
    }
}
