<?php

// Current Blade, in-memory records, archived page shell; no database access.
require __DIR__.'/render-appointment-table.php';

$documents = collect();
foreach (['submitted', 'processing', 'ready', 'released'] as $index => $status) {
    $document = new App\Models\DocumentRequest([
        'document_type' => 'tor', 'copies' => 1, 'purpose' => 'Employment requirements',
        'status' => $status, 'fee' => 150, 'payment_status' => 'verified', 'is_paid' => true,
        'created_at' => now(), 'assessment_required' => false,
    ]);
    $document->id = $index + 1;
    $document->created_at = now();
    $document->user_id = $index + 1;
    $document->setRelation('user', $records[$index]->user);
    foreach (['appointment', 'paymentAppointment', 'releaser', 'assessor'] as $relation) $document->setRelation($relation, null);
    $document->setRelation('appointmentItems', collect());
    $documents->push($document);
}

function renderRecordPage($name, $view, $data, $prefix = false) {
    $source = file_get_contents(resource_path('views/'.$view.'.blade.php'));
    preg_match("/@section\('content'\)(.*?)@endsection/s", $source, $content);
    preg_match("/@section\('content_header'\)(.*?)@endsection/s", $source, $header);
    preg_match('/@php\b.*?@endphp/s', $source, $setup);
    // Contact settings are outside the list presentation under test.
    $body = str_replace("@include('portal.partials.registrar-contact', ['documentRequestContact' => true])", '', $content[1]);
    $body = ($prefix ? $setup[0] : '').$body;
    file_put_contents(storage_path('framework/testing/'.$name.'-content.html'), Illuminate\Support\Facades\Blade::render($body, $data));
    file_put_contents(storage_path('framework/testing/'.$name.'-header.html'), Illuminate\Support\Facades\Blade::render($header[1], $data));
}

$common = ['errors' => new Illuminate\Support\ViewErrorBag];
renderRecordPage('staff-documents', 'registrar/documents/index', $common + [
    'requests' => new Illuminate\Pagination\LengthAwarePaginator($documents, 4, 15),
    'status' => 'all', 'statusCounts' => $documents->countBy('status'), 'allCount' => 4, 'releaseGroups' => collect(),
], true);
renderRecordPage('portal-documents', 'alumni/requests/index', $common + [
    'requests' => $documents, 'totalRequests' => 4, 'readyRequests' => 1, 'releasedDocs' => 1,
    'totalFees' => 600, 'receipts' => collect(), 'statusTimes' => collect(),
], true);
app()->instance('request', Illuminate\Http\Request::create('/appointments?section=appointments'));
renderRecordPage('portal-appointments', 'student/appointments/advising', $common + ['appointments' => $records]);
echo "Rendered document and consultation lists without database access.\n";
