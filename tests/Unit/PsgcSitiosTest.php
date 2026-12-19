<?php

namespace Tests\Unit;

use App\Services\PsgcLocationCatalog;
use Tests\TestCase;

class PsgcSitiosTest extends TestCase
{
    public function test_import_command_keeps_only_known_barangays_and_cleans_names(): void
    {
        $barangay = json_decode(file_get_contents(resource_path('data/psgc/barangays.json')), true)[0]['psgc_code'];
        $csv = tempnam(sys_get_temp_dir(), 'sitio') . '.csv';
        $out = tempnam(sys_get_temp_dir(), 'sitio') . '.json';
        file_put_contents($csv, "barangay_code,sitio\n{$barangay},  Sitio   Mahayahay \n{$barangay},Purok 2\n{$barangay},Purok 10\n{$barangay},Sitio Mahayahay\n9999999999,Not a barangay\n{$barangay},\n");

        $this->artisan('psgc:import-sitios', ['file' => $csv, '--output' => $out])->assertExitCode(0);

        $this->assertSame([$barangay => ['Purok 2', 'Purok 10', 'Sitio Mahayahay']], json_decode(file_get_contents($out), true));
        unlink($csv);
        unlink($out);
    }

    public function test_import_command_rejects_a_csv_without_the_expected_header(): void
    {
        $csv = tempnam(sys_get_temp_dir(), 'sitio') . '.csv';
        file_put_contents($csv, "code,name\n1,2\n");

        $this->artisan('psgc:import-sitios', ['file' => $csv, '--output' => $csv . '.json'])->assertExitCode(1);
        unlink($csv);
    }

    public function test_catalog_returns_an_empty_list_for_barangays_without_data_and_knows_real_barangays(): void
    {
        $catalog = new PsgcLocationCatalog();
        $barangay = json_decode(file_get_contents(resource_path('data/psgc/barangays.json')), true)[0]['psgc_code'];

        $this->assertTrue($catalog->hasBarangay($barangay));
        $this->assertFalse($catalog->hasBarangay('9999999999'));
        $this->assertSame([], $catalog->sitios($barangay));
    }
}
