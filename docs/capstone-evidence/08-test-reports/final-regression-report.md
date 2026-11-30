# Fresh regression results

Commit af2691c617fc8539736bede239df73275abd408c; collection date 2026-11-30; initially clean checkout. Default PHPUnit suites: 857 testcases, 857 passed, 0 failures, 0 errors, 0 skipped, 10619 assertions. Sum of testcase times 1269.704 s; authoritative wall duration is in phpunit-full.txt/XML.

Commands: php vendor/phpunit/phpunit/phpunit --no-coverage --colors=never --log-junit docs/capstone-evidence/08-test-reports/phpunit-full.xml; node --test tests/js/*.test.cjs tests/js/*.test.js tests/JavaScript/*.test.cjs. JS result: inspect javascript.txt (109 passing in this run).

The full suite contains document integrity/release, enrollment/payment/replacement/concurrency, PDF eligibility and appointment concurrency classes; overlapping focused counts must not be summed with this total. Browser harness results and standalone fixtures are separately reported and are not part of the default suite. Do not present fixtures as authenticated acceptance.

Unsuccessful cases: none in parsed full-suite JUnit. No expectations or business logic were modified for evidence collection.


Separate evidence runs: four additional scenario tests passed with 26 assertions after two initial fixture snapshot failures were corrected; initial logs are preserved. Existing authenticated harness: 8 tests / 121 assertions passed. Initial interface capture: 1 test / 9 assertions passed; Cashier follow-up: 1 test / 9 assertions passed after a missing-proof fixture failure. Standalone runners: 27/28 passed; pdf-downloads.cjs remains a fixture failure. These scopes are not added to the full-suite count.

The existing ui-ux-baseline.cjs requires a distinct dtc_ui_testing server and database-identity route. It was not run against an unverified localhost target. The newly appeared appointment-slot-buttons.cjs belongs to unrelated concurrent edits and was not included in this collection.


## Later working-tree drift

The checkout was clean at the start of the full 857-test run. During collection, unrelated edits appeared in AGENTS.md, resources/views/registrar/appointments/slots.blade.php, tests/Feature/AppointmentSlotManagementTest.php and tests/browser/appointment-slot-buttons.cjs. They were preserved without modification. See working-tree-final.txt. The earlier full-suite result does not validate those later local edits. The package identifies the commit and evidence timing; it is not an immutable build of the final dirty working tree.
