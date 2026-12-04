# Published schedule editing: implementation audit

Published timetable edits are not implemented. The admin timetable routes are protected by `auth` and `role:admin`; the existing update action rejects published drafts. Publishing creates `class_schedules` records tied to a timetable. Enrollment subject offerings reference those records, and the student and Registrar COR views and PDFs read their current schedule values.

Timetable mutations use the `timetable_locks` row inside a retried transaction. Enrollment submission, Registrar assignment and student replacement use separate transactions and offering row locks. Seat occupancy uses a current locking read after acquiring an offering lock. A published edit must coordinate with these paths, including assignments committed while an edit waits; a snapshot taken before the lock is insufficient. Mixed-section loads must be checked using each enrollment's subject offering records. Missing assignments cannot establish a conflict-free load.

The existing `NotificationService` supports event-keyed user notifications and queues email after commit. Schedule-change notifications require their own event identity and failure handling. Audit records support actor, action and structured metadata. Payment records and enrollment status must not be modified by a schedule change.

Before enabling editing, cover concurrent assignment and revision, current-read conflict detection, incomplete loads, room and instructor availability, rollback, COR output, audit and post-commit notification behavior. Verify authorized and unauthorized access, then run the focused and full suites against `dtc_testing`. The student and Registrar COR templates already show recorded section codes, including multiple sections.
