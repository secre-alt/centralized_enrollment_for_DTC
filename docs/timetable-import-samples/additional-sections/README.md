# Additional section draft examples

These 16 first-semester CSVs cover years 1–4 for BSCRIM, BSIS, BSTM and BTVTEd-FSM, alongside the original A-section samples. Each B section contains the same curriculum subject IDs as A. The number is the year: BSTM 1A and BSTM 1B are two Year 1 sections.

On Admin **Timetables**, use **Bulk import timetables** and select up to 16 files from this folder. Keep the filenames unchanged: `bstm-year-1-section-b-sem1.csv` explicitly targets `BSTM 1B`. Review the preview and apply only when every row is clear. Missing B sections become drafts; existing B sections are updated. A sections are preserved. Files without a section suffix retain the original program/year behavior and require an unambiguous destination when multiple sections exist.

All rows have active registry instructors and 30-seat classroom assignments. Schedules across all 32 A/B files have no section, instructor or room overlaps, stay within 08:00–17:00 and avoid the noon–1 PM lunch break. Each row uses MWF for 60 minutes or TTH for 90 minutes (180 minutes weekly); B patterns and times may differ from A to fit resource availability. Run `php vendor/phpunit/phpunit/phpunit --filter=TimetableSamplesTest --no-coverage` to check these sample constraints.

These are illustrative assignments, not approved teaching allocations. Subject IDs and resource names are database-specific. Import review checks current published schedules and rechecks conflicts when applying; later live changes can still require adjustments. Import creates drafts, not published offerings. No database migration is required.
