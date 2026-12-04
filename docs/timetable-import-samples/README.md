# Timetable import draft samples

For another section in every program/year, see [additional section draft examples](additional-sections/README.md). Bulk import recognizes their explicit section suffix and creates or updates B-section drafts while preserving A sections.

These CSVs are import-ready templates for the configured current semester (`1st`) and the four seeded programs. Each file contains every curriculum subject for one program and year exactly once.

Import them in one pass from the Admin **Timetables** page using **Bulk import timetables**. Select the sample CSV files together; preview every program/year, resolve any flagged assignments in the CSV, then apply. Existing published schedules update enrolled students' CORs; missing program/year timetables are created as drafts.

Every sample row uses the recurring format: MWF for 60 minutes or TTH for 90 minutes. Times and resources are coordinated across all 16 files, with no shared room/instructor overlaps and no overlapping subjects within a group. One 10-subject group uses four TTH meetings and six MWF meetings so its own schedule fits the day patterns.

All rooms and instructors referenced by the sample CSVs exist in the timetable resource registry. The rooms are active classrooms with 30-seat capacity, and the instructors are active with weekday availability from 08:00 to 17:00. These are illustrative schedules, not approved final timetables. Import review still checks active schedules across all programs for the selected academic year and semester, so existing live assignments can flag a row. Subject IDs are database-specific; regenerate these samples after replacing or reseeding curriculum data.

| Program | Year 1 | Year 2 | Year 3 | Year 4 |
| --- | --- | --- | --- | --- |
| BSCRIM | `bscrim-year-1-sem1.csv` | `bscrim-year-2-sem1.csv` | `bscrim-year-3-sem1.csv` | `bscrim-year-4-sem1.csv` |
| BSIS | `bsis-year-1-sem1.csv` | `bsis-year-2-sem1.csv` | `bsis-year-3-sem1.csv` | `bsis-year-4-sem1.csv` |
| BSTM | `bstm-year-1-sem1.csv` | `bstm-year-2-sem1.csv` | `bstm-year-3-sem1.csv` | `bstm-year-4-sem1.csv` |
| BTVTEd-FSM | `btvted-fsm-year-1-sem1.csv` | `btvted-fsm-year-2-sem1.csv` | `btvted-fsm-year-3-sem1.csv` | `btvted-fsm-year-4-sem1.csv` |


