<?php

// Read artifacts only. No Laravel bootstrap or database connection.
$dir = 'storage/framework/testing/qa';
function rows(string $file): array
{
    $fp = fopen($file, 'r');
    $header = fgetcsv($fp, 0, ',', '"', '');
    $rows = [];
    while ($row = fgetcsv($fp, 0, ',', '"', '')) {
        $rows[] = array_combine($header, $row);
    }
    fclose($fp);

    return $rows;
}

$map = [];
foreach (rows('tests/e2e/uat.csv') as $row) {
    [$id, $links, $fr, $scope] = array_values($row);
    $map[$id] = [$scope, $fr, array_filter(explode(' ', $links))];
}
preg_match_all('/^\| (U\d\d) \|/m', file_get_contents('docs/user-acceptance-testing.md'), $ids);
if (count($map) !== 58 || array_keys($map) !== $ids[1]) {
    throw new RuntimeException('UAT matrix drift');
}
foreach (rows('docs/capstone-evidence/09-documentation/requirements-traceability-matrix.csv') as $row) {
    if (str_starts_with($row['Requirement ID'], 'FR-')) {
        preg_match_all('/\w+Test::\w+/', $row['Implementation'], $links);
        $map[$row['Requirement ID']] = [$row['Statement'], $row['Test'], array_unique($links[0])];
    }
}
if (count($map) !== 74) {
    throw new RuntimeException('Functional requirement drift');
}
$journeys = [
    'admission' => 'U04 U06 U11 FR-14 FR-15',
    'hold' => 'U12 FR-14',
    'full-subject' => 'U11 U12 FR-06 FR-14 FR-15',
    'gcash' => 'U11 FR-05 FR-06 FR-15',
    'replacement' => 'U15 FR-16',
    'refund' => 'U17 FR-16',
    'roles' => 'U01 U02 U47 U50 FR-01',
    'layout' => 'U04 U47',
    'confirmations' => 'U48 U50',
];
$cases = [];
$missing = [];
foreach (['php', 'migration-retest', 'additional', 'js', 'browser', 'confirmations-retest', 'e2e'] as $phase) {
    $file = "$dir/$phase.xml";
    if (!is_file($file) || !filesize($file)) {
        if (!in_array($phase, ['additional', 'migration-retest', 'confirmations-retest'], true)) {
            $missing[] = $phase;
        }
        continue;
    }
    $report = simplexml_load_file($file);
    if (!$report) {
        throw new RuntimeException("Invalid $file");
    }
    foreach ($report->xpath('//testcase') as $case) {
        $class = basename(str_replace('\\', '/', (string) ($case['class'] ?? $case['file'])));
        $status = isset($case->error) ? 'error' : (isset($case->failure) ? 'failed' : (isset($case->skipped) ? 'skipped' : 'passed'));
        $name = $class.'::'.$case['name'];
        if ($class === 'AdmissionEnrollmentBrowserTest' && preg_match('/with data set "([^"]+)"/', $name, $dataset)) {
            $name .= ' '.($journeys[$dataset[1]] ?? '');
        }
        $cases[] = [$phase, trim($name), $status, "$phase.xml"];
    }
}
$pw = "$dir/playwright.json";
$browser = is_file($pw) ? json_decode(file_get_contents($pw), true, 512, JSON_THROW_ON_ERROR) : [];
$artifacts = fopen("$dir/artifacts.csv", 'w');
fputcsv($artifacts, ['Project', 'Test', 'Attachment', 'Evidence file', 'SHA-256'], ',', '"', '');
$evidence = [];
$suites = $browser['suites'] ?? [];
while ($suites) {
    $suite = array_pop($suites);
    array_push($suites, ...($suite['suites'] ?? []));
    foreach ($suite['specs'] as $spec) {
        foreach ($spec['tests'] as $test) {
            $results = $test['results'];
            $last = end($results);
            $project = $test['projectName'];
            $cases[] = ['playwright', $project.' '.$spec['title'], $last['status'] ?? 'untested', 'html/index.html'];
            foreach ($last['attachments'] ?? [] as $item) {
                $type = $item['contentType'];
                if (isset($item['path'])) {
                    $file = 'results/'.basename(dirname($item['path'])).'/'.basename($item['path']);
                } elseif ($type === 'image/png') {
                    $file = 'html/data/'.sha1(base64_decode($item['body'])).'.png';
                } else {
                    $file = 'playwright.json';
                }
                $hash = is_file("$dir/$file") ? hash_file('sha256', "$dir/$file") : 'missing';
                if ($hash === 'missing') {
                    $missing[] = $file;
                }
                $evidence[$type] = ($evidence[$type] ?? 0) + 1;
                fputcsv($artifacts, [$project, $spec['title'], $item['name'], $file, $hash], ',', '"', '');
            }
        }
    }
}
fclose($artifacts);
$fp = fopen("$dir/cases.csv", 'w');
fputcsv($fp, ['Phase', 'Test', 'Result', 'Evidence', 'Related IDs'], ',', '"', '');
$counts = $hits = $totals = [];
foreach ($cases as [$phase, $name, $status, $artifact]) {
    $ids = [];
    foreach ($map as $id => [, , $links]) {
        $match = in_array($phase, ['browser', 'confirmations-retest', 'playwright'], true) && in_array($id, explode(' ', $name), true);
        foreach ($links as $link) {
            if (explode('::', $name)[0] === $link || explode(' with data set ', $name)[0] === $link) {
                $match = $hits[$id][$link] = true;
            }
        }
        if ($match) {
            $ids[] = $id;
            $counts[$id][$status] = ($counts[$id][$status] ?? 0) + 1;
        }
    }
    $totals[$phase][$status] = ($totals[$phase][$status] ?? 0) + 1;
    fputcsv($fp, [$phase, $name, $status, $artifact, implode(' ', $ids)], ',', '"', '');
}
fclose($fp);
$fp = fopen("$dir/inventory.csv", 'w');
fputcsv($fp, ['ID', 'Scope', 'Related IDs', 'Automated evidence', 'Missing references', 'Institutional acceptance'], ',', '"', '');
$body = '';
foreach ($map as $id => [$scope, $related, $links]) {
    $absent = array_diff($links, array_keys($hits[$id] ?? []));
    $result = isset($counts[$id]) ? json_encode($counts[$id]) : 'untested';
    $row = [$id, $scope, $related, $result, implode(' ', $absent), 'Not assessed'];
    fputcsv($fp, $row, ',', '"', '');
    $body .= '<tr><td>'.implode('</td><td>', array_map('htmlspecialchars', $row)).'</td></tr>';
}
fclose($fp);
$summary = json_encode(['results' => $totals, 'attachments' => $evidence, 'missing' => $missing], JSON_PRETTY_PRINT);
echo $summary.PHP_EOL;
$time = (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format('Y-m-d H:i:s T');
file_put_contents("$dir/index.html", <<<HTML
<!doctype html><html lang="en"><meta charset="utf-8"><title>DTC EMS testing evidence</title>
<style>body{font:16px system-ui;margin:3%}table{border-collapse:collapse;width:100%}th,td{padding:.6rem;text-align:left;border-bottom:1px solid #bbb;overflow-wrap:anywhere}th{background:#154739;color:white}tr:nth-child(even){background:#f2f6f4}</style>
<h1>DTC EMS testing evidence</h1><p>Generated $time · Local synthetic data · Restricted QA files</p>
<a href="html/index.html">Playwright report</a> · <a href="cases.csv">Test register</a> · <a href="inventory.csv">Traceability CSV</a> · <a href="artifacts.csv">Evidence files and hashes</a>
<p>Counts describe related automated checks. They may overlap. The e2e row is the PHP host process.
FR mappings are provisional. No institutional UAT decisions were made.</p>
<pre>$summary</pre><table><thead><tr><th>ID<th>Scope<th>Related<th>Results<th>Missing references<th>Acceptance</tr></thead><tbody>$body</tbody></table></html>
HTML);
if ($missing || empty($totals['playwright']) || !empty($browser['errors'])) {
    exit(1);
}
foreach ($totals as $statuses) {
    if (array_diff(array_keys($statuses), ['passed'])) {
        exit(1);
    }
}
