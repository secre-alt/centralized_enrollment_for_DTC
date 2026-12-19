<?php

namespace Tests\Unit;

use App\Services\PsgcLocationCatalog;
use Tests\TestCase;

class PsgcPostalCodesTest extends TestCase
{
    private function postalCodes(): array
    {
        $path = dirname(__DIR__, 2) . '/resources/data/psgc/postal_codes.json';

        return json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_every_postal_entry_belongs_to_a_known_city_and_is_a_valid_philippine_zip(): void
    {
        $cities = json_decode(file_get_contents(dirname(__DIR__, 2) . '/resources/data/psgc/cities.json'), true);
        $cityCodes = array_column($cities, 'psgc_code');

        foreach ($this->postalCodes() as $code => $entry) {
            $this->assertContains((string) $code, $cityCodes, "Unknown city code {$code}");
            foreach ((array) $entry as $zip) {
                $this->assertMatchesRegularExpression('/^[1-9][0-9]{3}$/', $zip, "Invalid ZIP for {$code}");
            }
        }
    }

    public function test_known_cities_resolve_to_their_own_zip_codes(): void
    {
        $postal = $this->postalCodes();

        $this->assertSame('6344', $postal['0701218000']); // Danao, Bohol
        $this->assertSame('6004', $postal['0702223000']); // Danao City, Cebu
        $this->assertSame('6000', $postal['0730600000']); // City of Cebu
        $this->assertSame('3011', $postal['0301421000']); // San Miguel, Bulacan (not the Tarlac ZIP)
        $this->assertSame('8506', $postal['1600302000']); // Bunawan, Agusan del Sur (not Davao's)
        $this->assertSame('2113', $postal['0300812000']); // Samal, Bataan
        $this->assertSame('8119', $postal['1102317000']); // Island Garden City of Samal
    }

    public function test_multi_zip_cities_are_never_given_a_single_forced_zip(): void
    {
        $postal = $this->postalCodes();

        $this->assertIsArray($postal['1381300000']); // Quezon City: ZIP varies by barangay
        $this->assertIsArray($postal['1380600000']); // City of Manila
        $this->assertContains('8016', $postal['1130700000']); // City of Davao has several ZIPs
    }

    public function test_catalog_exposes_the_postal_map(): void
    {
        $this->assertSame($this->postalCodes(), (new PsgcLocationCatalog())->postalCodes());
    }
}
