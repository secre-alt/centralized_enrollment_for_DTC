# PSGC lookup snapshot

These compact JSON files contain PSGC codes, names, and parent relationships used by the applicant location picker and server validation. They were sourced from the MIT-licensed `fish-and-bear/psgc` project (`psgc/data/core`, Q1 2026 data): https://github.com/fish-and-bear/psgc

The project republishes PSA PSGC data and is not affiliated with PSA. Refresh this snapshot when PSA publishes a newer PSGC masterlist. The source's province data includes pseudo-provinces so independent cities can be represented; the picker presents those cities directly from their region. The snapshot intentionally excludes coordinates and population.


Barangays were imported from the same repository on 2026-11-07 (`psgc/data/core/barangays.json`): 42,010 unique codes, reduced to code, name and city parent. The source represents Manila through 14 district parents; those 897 barangays are mapped to the existing City of Manila code 1380600000. All resulting parent codes are checked against the bundled city snapshot. The form loads only one city at a time from its own Laravel endpoint.

## Postal codes (`postal_codes.json`)

Maps each city/municipality PSGC code to its ZIP code, used to auto-fill the applicant's postal code. A string is the city's single ZIP code; an array lists several ZIPs (an empty array means the ZIP varies by barangay, as in Metro Manila, so nothing is filled). Cities that could not be matched with confidence (55 of 1,642, mostly newly created BARMM municipalities) are absent and remain manual entry.

Source: GeoNames Philippines postal codes (CC BY 4.0, https://www.geonames.org), via the `@ph-dev-utils/postal` 0.2.0 package, joined to this snapshot by older PSGC code and, when that failed, by name within the same province (ambiguous names were dropped, not guessed). The result was cross-checked against the PHLPost-sourced `phzipcodes` 0.1.6 dataset (956 overlapping cities agreed; the one mismatch was a data-entry error in that package). Three cities where the source attached another place's ZIP (Samal, San Miguel, Bunawan) were corrected by hand. The data is community-sourced, not an official PHLPost feed; refresh it when the PSGC snapshot is refreshed.

## Sitio / purok suggestions (`sitios.json`)

PSGC stops at the barangay level, so sitios and puroks come from a separate, partial list keyed by barangay PSGC code (`php artisan psgc:import-sitios file.csv`; CSV columns `barangay_code,sitio`). They only feed the optional suggestions on the admission form; applicants can always type their own.

Currently loaded: Bohol only, 379 sitio/purok names for 202 of its 1,109 barangays, compiled from public documents that print purok or sitio in addresses (DepEd school masterlist, PCIC program lists, DOT accreditations, DPWH/DSWD/TESDA lists and similar). Every code was checked against `barangays.json`. Coverage is incomplete and unreviewed by the barangays themselves; treat it as suggestions, not an official register.
