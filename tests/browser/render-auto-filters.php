<?php

// Render every shared GET filter form with in-memory options; no database access.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['database.connections.mysql.database' => 'dtc_testing']);
$option = (object) ['id' => 1, 'code' => 'BSIT', 'name' => 'Sample program', 'email' => 'staff@example.test', 'is_active' => true];
$paginator = new Illuminate\Pagination\LengthAwarePaginator([], 0, 10);
$data = [
    'errors' => new Illuminate\Support\ViewErrorBag,
    'programs' => collect([$option]), 'hostingPrograms' => collect([$option]), 'actors' => collect([$option]),
    'services' => collect([$option]), 'actionTypes' => ['payment.verified'],
    'academicFilters' => collect(['school_year' => ['2026-2027'], 'year_level' => [1], 'semester' => [1]])->map(fn ($values) => collect($values))->all(),
    'logs' => $paginator, 'records' => $paginator, 'appointments' => $paginator, 'users' => $paginator, 'applications' => $paginator,
    'requests' => $paginator, 'enrollments' => $paginator, 'transactions' => $paginator, 'notifications' => $paginator,
    'listFilterCount' => 0, 'auditFilterCount' => 0, 'auditHasFilters' => false,
    'stuFilterCount' => 0, 'stuHasFilters' => false, 'promotionEligible' => false, 'type' => 'students',
    'userFilterCount' => 0, 'userHasFilters' => false, 'appFilterCount' => 0, 'appHasFilters' => false,
    'payFilterCount' => 0, 'filter' => 'all', 'payFilterLabels' => ['all' => 'All', 'verified' => 'Verified'],
    'counts' => collect(['verified' => 1]), 'statusCounts' => collect(['verified' => 1]), 'statusLabels' => ['verified' => 'Verified'], 'documentFiltersOpen' => false,
    'status' => 'all', 'state' => 'all', 'kind' => 'consultation', 'filtersOpen' => false, 'advancedFilterCount' => 0,
    'serviceId' => null, 'filterChips' => collect(), 'filterQuery' => [], 'clearFilterUrl' => '/appointments',
    'currentStatus' => '', 'advancedCount' => 0, 'role' => 'admin', 'categories' => ['enrollment', 'document'],
    'ttFilterCount' => 0, 'timetableDraft' => null, 'resourceFilterCount' => 0, 'resourceKind' => 'room',
];
$views = [
    'audit' => 'admin/settings/audit', 'users' => 'admin/users/index',
    'applications' => 'registrar/applications/index', 'students' => 'registrar/students/index',
    'documents' => 'registrar/documents/index', 'appointments' => 'registrar/appointments/index',
    'enrollments' => 'registrar/enrollments/index', 'document-payments' => 'cashier/document-payments/index',
    'payments' => 'cashier/payments/index', 'notifications' => 'notifications/index',
    'requests' => 'alumni/requests/index', 'history' => 'transactions/index',
    'timetables' => 'admin/programs/partials/timetable',
];
$fixtures = [];
foreach ($views as $name => $view) {
    app()->instance('request', Illuminate\Http\Request::create('/fixture/'.$name));
    $source = file_get_contents(resource_path('views/'.$view.'.blade.php'));
    preg_match_all('/<form\b[^>]*method="GET".*?<\/form>/s', $source, $matches);
    foreach ($matches[0] as $index => $form) {
        if (!str_contains($form, 'dtc-fl') && !str_contains($form, 'ph-filters')) continue;
        // Sorting is associated with the appointment form from outside its DOM subtree.
        if ($name === 'appointments') {
            preg_match('/<div class="rg-appointment-sort">.*?<\/div>/s', $source, $sort);
            $form .= $sort[0];
        }
        $fixtures[$name.'-'.$index] = Illuminate\Support\Facades\Blade::render($form, $data + ['sort' => 'soonest']);
    }
}
file_put_contents(storage_path('framework/testing/auto-filter-forms.json'), json_encode($fixtures, JSON_THROW_ON_ERROR));
echo 'Rendered '.count($fixtures)." shared filter forms without database access.\n";
