# Appointment slot safeguards implementation plan

Goal: implement the approved slot audit recommendations on the existing Registrar page.

Architecture: reuse the slot controller, model, scheduling service, confirmation dialog and audit log. Retain appointment/lifecycle/payment history. No dependencies or schema changes.

1. Add failing feature checks for filters, started-slot mutation rejection, protected history, cleanup preview/confirmation, and access boundaries.
2. Add shared temporal/history queries to AppointmentSlot. Remove unused all-slot calculations; reuse loaded capacity counts.
3. Serialize manual create/update and automatic generation with one database advisory lock; check overlaps inside the transaction using current reads.
4. Add date-range cleanup preview and confirmed deletion of reviewed IDs, with locked history rechecks and an audit entry.
5. Update the existing Blade page and browser fixture for upcoming/past/all filters, in-progress labels, protected actions and cleanup confirmation.
6. Run focused suites and real MySQL concurrency checks sequentially, then full PHPUnit and browser checks. Document results and manual acceptance limits. Do not stage or commit.
