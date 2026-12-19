<?php

namespace App\Console\Commands;

use App\Services\PsgcLocationCatalog;
use Illuminate\Console\Command;

/** Builds resources/data/psgc/sitios.json from a CSV with the columns barangay_code,sitio. */
class ImportPsgcSitios extends Command
{
    protected $signature = 'psgc:import-sitios {file : CSV with a header row: barangay_code,sitio}
        {--output= : Write here instead of resources/data/psgc/sitios.json}
        {--merge : Keep sitios already in the output file instead of replacing it}';

    protected $description = 'Import sitio/purok suggestions per barangay for the admission form';

    public function handle(PsgcLocationCatalog $catalog): int
    {
        $file = (string) $this->argument('file');
        if (!is_readable($file) || ($handle = fopen($file, 'r')) === false) {
            $this->error("Cannot read {$file}.");

            return self::FAILURE;
        }

        $output = $this->option('output') ?: resource_path('data/psgc/sitios.json');
        $result = $this->option('merge') && is_file($output)
            ? (json_decode(file_get_contents($output), true, 512, JSON_THROW_ON_ERROR) ?: [])
            : [];

        $header = array_map(fn ($name) => strtolower(trim((string) $name)), fgetcsv($handle) ?: []);
        $codeColumn = array_search('barangay_code', $header, true);
        $sitioColumn = array_search('sitio', $header, true);
        if ($codeColumn === false || $sitioColumn === false) {
            fclose($handle);
            $this->error('The CSV header must contain barangay_code and sitio.');

            return self::FAILURE;
        }

        $known = [];
        $imported = $skipped = 0;
        while (($row = fgetcsv($handle)) !== false) {
            $code = trim((string) ($row[$codeColumn] ?? ''));
            $name = trim(preg_replace('/\s+/u', ' ', (string) ($row[$sitioColumn] ?? '')));
            if ($code === '' && $name === '') {
                continue;
            }
            $known[$code] ??= $catalog->hasBarangay($code);
            if (!$known[$code] || $name === '' || mb_strlen($name) > 255) {
                $skipped++;

                continue;
            }
            $result[$code][] = $name;
            $imported++;
        }
        fclose($handle);

        foreach ($result as $code => $names) {
            $names = array_values(array_unique($names));
            usort($names, fn ($a, $b) => strnatcasecmp($a, $b));
            $result[$code] = $names;
        }
        ksort($result);
        file_put_contents($output, json_encode($result ?: new \stdClass(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n");

        $this->info("Imported {$imported} sitio rows for " . count($result) . " barangays; skipped {$skipped} (unknown barangay code or empty/oversized name).");

        return self::SUCCESS;
    }
}
