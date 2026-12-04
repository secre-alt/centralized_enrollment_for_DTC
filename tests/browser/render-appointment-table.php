<?php

// Render current Blade with in-memory records; no database fixtures or authenticated session.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['database.connections.mysql.database' => 'dtc_testing']);

$records = collect();
foreach ([
    ['John Mark Abis', 'john.mark@example.test', 'General Registrar Consultation / Advising', '', 'confirmed', -2],
    ['Rico Santos Calatrava', 'rico.santos@example.test', 'Submission of Original Requirements', 'Scholarship', 'confirmed', 0],
    ['Julius Jess Tanutanu Estose', 'julius.jess@example.test', 'Submission of Original Requirements', 'Submission of enrollment requirements', 'confirmed', 3],
    ['Alexandra Maria De Los Santos', str_repeat('long.email.', 7).'@example.test', 'General Registrar Consultation / Advising', str_repeat('Long purpose ', 20), 'pending', 4],
    ['Jamie Reyes', 'jamie@example.test', 'General Registrar Consultation / Advising', 'Academic records', 'checked_in', 0],
    ['Pat Cruz', 'pat@example.test', 'General Registrar Consultation / Advising', 'Pending review', 'pending', -1],
] as $index => [$name, $email, $service, $purpose, $status, $days]) {
    $appointment = new App\Models\Appointment([
        'appointment_service_id' => 1, 'purpose' => $purpose, 'status' => $status,
        'reference_number' => 'TEST-'.($index + 1), 'lifecycle_version' => 0,
    ]);
    $appointment->id = $index + 1;
    $appointment->setRelation('user', new App\Models\User(['name' => $name, 'email' => $email]));
    $appointment->setRelation('service', new App\Models\AppointmentService(['name' => $service]));
    $appointment->setRelation('slot', new App\Models\AppointmentSlot([
        'date' => today()->addDays($days)->toDateString(), 'start_time' => '09:00:00', 'end_time' => '09:30:00',
    ]));
    $records->push($appointment);
}

$appointments = new Illuminate\Pagination\LengthAwarePaginator($records, $records->count(), 15);
$source = file_get_contents(resource_path('views/registrar/appointments/index.blade.php'));
preg_match("/@section\('content'\)(.*?)@endsection/s", $source, $content);
preg_match("/@section\('content_header'\)(.*?)@endsection/s", $source, $header);
$data = [
    'appointments' => $appointments, 'status' => 'all', 'sort' => 'soonest', 'kind' => 'consultation',
    'counts' => ['all' => $records->count()], 'report' => collect([
        (object) ['service' => $records[0]->service, 'status' => 'confirmed', 'total' => 2],
        (object) ['service' => $records[1]->service, 'status' => 'pending', 'total' => 1],
        (object) ['service' => $records[1]->service, 'status' => 'completed', 'total' => 3],
    ]), 'services' => collect(),
    'errors' => new Illuminate\Support\ViewErrorBag,
];
$rendered = Illuminate\Support\Facades\Blade::render($content[1], $data);
if (substr_count($rendered, 'class="u-actions-gap u-gap-8 rg-booking-actions"') !== 6) {
    throw new RuntimeException('Expected six appointment rows from the current template.');
}
file_put_contents(storage_path('framework/testing/appointment-table-content.html'), $rendered);
file_put_contents(storage_path('framework/testing/appointment-table-header.html'), Illuminate\Support\Facades\Blade::render($header[1], $data));
echo "Rendered six in-memory appointments from current Blade.\n";
