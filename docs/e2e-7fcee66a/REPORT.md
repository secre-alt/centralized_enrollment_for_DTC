# DTC EMS end-to-end verification, 21 December 2026

**Browser suite passed. Local freeze remains NO-GO.** Open security headers, logging, audit coverage, recovery consistency and historical date findings in the earlier freeze assessment still require closure. Full backend repetitions from the earlier candidate do not qualify this revision.

The final run used main at 55c7a9ec79457a1a1012cc6072385d4c7f0a3d25 (2026-12-21T20:32:54+08:00) plus rerun.patch. See rerun-source.json for hashes. The directory name reflects the initial checkout 7fcee66a. A concurrent edit restored the ZIP field, paired it with the street field and changed the example text. The view was committed separately during testing. The final repeat covers the confirmed paired layout.

| Run | Tests | Assertions | Outcome |
| --- | ---: | ---: | --- |
| Initial browser | 13 | 194 | 1 failure, Remedios suggestion absent when checked |
| Admission and layout recheck | 2 | 25 | Passed |
| Admission requirements, education, location and validation | 24 | 560 | Passed |
| JavaScript | 112 | — | Passed |
| Final full browser repeat | 13 | 194 | Passed, zero skips or errors |

An initial Blade cache rename failed with Windows access denied. A separate compiled view directory resolved that issue. Despite its filename, postal-red passed after the concurrent postal edit. The cause of the intermittent barangay failure remains unknown. The original Remedios assertion passed twice afterwards. Additional checks confirm HTTP 200, the selected code and persistence of Remedios, Purok One and ZIP 6344 for Danao, Bohol. The address test now activates the real theme button and checks Next above the footer. Six screenshots reviewed at 390, 768 and 1366 pixels show a dark header in dark mode, stacked mobile fields and aligned tablet and desktop fields.

Headless Edge exercised actual local Laravel HTTP routes with synthetic accounts on MySQL 8.4.11 dtc_testing. Coverage included submission through approval, enrollment holds, replacement, cash and GCash verification, refund reconciliation, 60 role/page checks, 84 confirmation states, exam booking, public feedback and 240 shared accessibility states. Automated accessibility checks have limited scope. Profile cropping still requires the CDN. No external transfers, formal UAT, operational migration or deployment occurred.

See logs/full-repeat.xml, matrix.csv and selected browser artifacts. Earlier packages remain historical. No new migration or dependency is needed for these tests.
