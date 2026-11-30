<?php

namespace Tests\Feature;

use App\Http\Controllers\Student\AppointmentController;
use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\CourseSubject;
use App\Models\Program;
use App\Models\StudentProfile;
use App\Models\TimetableDraft;
use App\Models\TimetableResource;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

// No database fixtures: exercise the real templates and PDF renderer independently.
class PdfPresentationTest extends TestCase
{
    public function test_populated_and_empty_exports_render_with_escaped_text_and_clear_status(): void
    {
        $user = new User(['name' => '<script>Sample</script>']);
        $record = (new StudentProfile(['student_number' => 'PDF-1', 'first_name' => '<script>Sample</script>', 'academic_status' => 'active']))
            ->setRelation('user', $user)->setRelation('program', new Program(['name' => 'BS Example']));
        $draft = (new TimetableDraft(['group_code' => 'DEMO-1', 'status' => 'draft', 'is_demo' => true, 'year_level' => 1, 'school_year' => '2026-2027', 'semester' => 1]))
            ->setRelation('program', new Program(['name' => 'BS Example']));
        $appointment = (new Appointment(['status' => 'cancelled', 'purpose' => '<script>Sample</script>']))
            ->setRelation('user', $user)->setRelation('service', null)
            ->setRelation('slot', new AppointmentSlot(['date' => '2026-12-01', 'start_time' => '08:00:00', 'end_time' => '08:30:00']));
        $cases = [
            'receipt' => ['transactions.receipt', ['amountCents' => 50010, 'transaction' => (object) [
                'receipt_no' => 'TEST-OR', 'transaction_key' => 'E-1', 'payer' => '<script>Sample</script>', 'related' => 'Enrollment #1',
                'method' => 'cash', 'reference' => null, 'verified_at' => '2026-11-30 00:00:00', 'staff_name' => 'Cashier', 'refund_status' => null,
            ]], '500.10'],
            'academic' => ['registrar.students.pdf', ['record' => $record], 'not an official transcript'],
            'appointment' => ['student.appointments.pdf', ['appointment' => $appointment], 'Cancelled'],
            'timetable-empty' => ['admin.programs.timetable-pdf', ['draft' => $draft, 'rows' => collect(), 'subjects' => collect(), 'resources' => collect()], 'No saved assignments'],
            'timetable-populated' => ['admin.programs.timetable-pdf', ['draft' => $draft, 'rows' => collect([['subject_id' => 1, 'room_id' => 2, 'instructor_id' => 3, 'pattern' => 'MWF', 'start' => '08:00', 'end' => '09:00', 'issue' => 'Needs review']]),
                'subjects' => collect([1 => new CourseSubject(['subject_code' => 'SUB101', 'subject_name' => '<script>Sample</script>'])]),
                'resources' => collect([2 => new TimetableResource(['name' => 'Room A']), 3 => new TimetableResource(['name' => 'Instructor A'])])], 'Demonstration only'],
        ];
        foreach ($cases as $name => [$view, $data, $expected]) {
            $html = view($view, $data)->render();
            $this->assertStringContainsString($expected, $html);
            $this->assertStringNotContainsString('<script>Sample</script>', $html);
            $pdf = Pdf::loadHTML($html)->setPaper('a4', str_starts_with($name, 'timetable') ? 'landscape' : 'portrait')->output();
            $this->assertStringStartsWith('%PDF-', $pdf);
            $directory = storage_path('framework/testing/pdf-downloads');
            if (! is_dir($directory)) {
                mkdir($directory, 0755, true);
            }
            file_put_contents($directory.'/'.$name.'.pdf', $pdf);
            file_put_contents($directory.'/'.$name.'.html', $html);
        }
    }

    public function test_portal_ownership_is_checked_before_loading_appointment_relations(): void
    {
        $request = Request::create('/portal/appointments/1/pdf');
        $request->setUserResolver(fn () => (new User)->forceFill(['id' => 2]));
        $appointment = new Appointment(['user_id' => 1]);
        $this->expectException(HttpException::class);
        (new AppointmentController)->pdf($request, $appointment);
    }

    public function test_download_routes_keep_the_existing_role_boundaries(): void
    {
        foreach ([
            'registrar.students.pdf' => 'role:registrar|admin',
            'admin.timetables.pdf' => 'role:admin',
            'cashier.payments.receipt.pdf' => 'role:cashier|admin',
            'portal.appointments.pdf' => 'role:student|alumni|new_applicant',
        ] as $name => $role) {
            $route = app('router')->getRoutes()->getByName($name);
            $this->assertNotNull($route);
            $this->assertContains('auth', $route->gatherMiddleware());
            $this->assertContains($role, $route->gatherMiddleware());
        }
    }
}
