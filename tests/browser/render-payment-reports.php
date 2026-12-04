<?php

// Current Blade with in-memory financial events; no database access or financial writes.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['database.connections.mysql.database' => 'dtc_testing']);
$source = file_get_contents(resource_path('views/reports/payments/index.blade.php'));
preg_match("/@section\('content'\)(.*?)@endsection/s", $source, $content);
preg_match("/@section\('content_header'\)(.*?)@endsection/s", $source, $header);
$filters = App\Services\Reports\PaymentReportFilters::fromArray(['period' => 'last_7_days', 'type' => 'enrollment', 'method' => 'gcash']);
foreach (['populated', 'empty'] as $state) {
    $empty = $state === 'empty';
    $rows = collect();
    if (!$empty) foreach (['collection', 'refund'] as $event) $rows->push((object) [
        'occurred_at' => '2026-12-04 09:00:00', 'verified_at' => $event === 'refund' ? '2026-12-03 09:00:00' : '2026-12-04 09:00:00',
        'reference' => str_repeat('Reference-', 8), 'payer' => 'Alexandra Maria De Los Santos',
        'type' => 'enrollment', 'method' => 'gcash', 'event' => $event,
        'cents' => $event === 'refund' ? 75000 : 50000, 'staff' => 'Recorded Cashier',
    ]);
    $data = [
        'filters' => $filters, 'errors' => new Illuminate\Support\ViewErrorBag,
        'summary' => ['gross' => $empty ? 0 : 50000, 'refunds' => $empty ? 0 : 75000, 'net' => $empty ? 0 : -25000, 'verified_count' => $empty ? 0 : 1, 'event_count' => $rows->count(), 'undated_count' => $empty ? 0 : 1],
        'transactions' => new Illuminate\Pagination\LengthAwarePaginator($rows, $rows->count(), 25),
        'chart' => ['interval' => 'Daily', 'points' => [['label' => 'Dec 4, 2026', 'gross' => 50000, 'refunds' => 75000]]],
    ];
    foreach (['content' => $content[1], 'header' => $header[1]] as $part => $blade) file_put_contents(storage_path('framework/testing/payment-reports-'.$state.'-'.$part.'.html'), Illuminate\Support\Facades\Blade::render($blade, $data));
}
echo "Rendered populated/negative-net and empty payment report fixtures without database access.\n";
