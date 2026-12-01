# Enrollment section capacity defense guide

Defense date: December 3, 2026  
Prepared: December 1, 2026  
Scope: BSTM 1A becoming full and opening BSTM 1B in the existing DTC Enrollment Management System.

## Main explanation

The system supports enrolling students into another available first-year section when BSTM 1A is full. BSTM 1A and BSTM 1B both represent first year; A and B identify different groups. Opening another group does not promote a student or change the student's degree program.

In the current implementation, an Admin creates and publishes the new group's subject offerings, schedules and capacity. The Registrar assigns sections to students already waiting. New enrollment submissions can receive a complete eligible published group automatically. A paid student whose existing assignment must change follows the subject replacement process and confirms the revised choices without making another payment.

This is a defensible implementation if presented as staff-controlled section creation with validated assignment. Do not describe it as automatic section creation or automatic transfer of every waiting student.

## Suggested spoken answer

> When BSTM 1A is full, authorized staff can open BSTM 1B for the same year level and academic term. In our current system, Admin publishes the new offerings and Registrar handles students already waiting for sections. New submissions are automatically assigned only when a complete published group has available seats and a valid schedule. If no group fits, payment is blocked until Registrar assigns the complete load. For students who already paid and need a section change, the system preserves the verified payment and requires student confirmation through enrollment revision. Capacity is checked again when the assignment is saved.

## Implemented scenarios

| Situation | Implemented response | Responsible actor |
| --- | --- | --- |
| BSTM 1A has seats for the complete selected load | Assign the selected subjects together from an eligible published group; enrollment remains pending and unpaid. | System at new submission |
| BSTM 1A is full and BSTM 1B already has a complete eligible load | Skip the full group and try the next eligible published group. | System at new submission |
| All eligible groups are full, incomplete or otherwise invalid | Keep the enrollment pending on a section-assignment hold. The hold reserves no seats and blocks payment. | System; Registrar resolves the hold |
| Admin opens BSTM 1B after a student is already on hold | Publish the offerings, then record the student's complete section assignments. Publishing alone does not clear the hold. | Admin, then Registrar |
| A mixed-year or irregular load does not fit one published group | Leave it for Registrar assignment. The automatic path does not assemble a load across groups. | Registrar |
| One subject offering is unavailable in a paid enrollment | Return the affected subject for revision; student selects an eligible offering and confirms. Preserve the original payment and unaffected subjects. | Registrar, then student |
| Several paid subjects need replacement | Validate and save all affected replacements together. A failure leaves the existing load unchanged. | Student submission, then Registrar review |
| No eligible replacement is available | Prevent revision submission. Student can contact Registrar or explicitly request refund follow-up. | Student and Registrar; Cashier for refunds |
| Two students attempt to take the final seat | Lock the offering and recheck committed occupancy before saving. The focused concurrency tests verify controlled simultaneous requests. | Server |
| Student requests a refund instead of revision | End the active academic enrollment through the existing rejected state and record pending refund follow-up. The original collection stays verified. | Student, then Cashier |
| Cashier records an actual full refund | Require the exact full amount and refund reference; record the confirmer and time. The system does not send money externally. | Cashier |
| Enrollment is already approved | Ordinary revision actions cannot edit the approved record. | Server enforcement |

Capacity belongs to each subject offering, not just the group label. BSTM 1B needs the required subject offerings for the student's load, with available capacity, valid schedules and the correct term. Merely entering a new section name is insufficient.

Assigned pending and approved enrollments occupy seats. An explicit unpaid section-assignment hold does not. Legacy active enrollments with unknown section assignments require reconciliation before the system can confirm availability. There is no configured automatic seat-expiry period.

## Full sections and Irregular subject selection

A full section is a capacity issue. It does not automatically make a student Irregular, and selecting an Irregular load does not bypass section capacity or authorize unrelated subjects.

| Example | Appropriate handling |
| --- | --- |
| BSTM 1A is full, but BSTM 1B offers the same selected subjects with seats | Use the available offerings. A same-subject section change alone does not require Irregular status; preserve existing academic load treatment. |
| A new unpaid student needs a different subject load | The irregular-selection path permits a nonstandard load within the existing subject-selection rules. Registrar must review academic eligibility, prerequisites and permitted units. Every subject still needs a valid available offering; if no complete published group fits, hold payment until Registrar assigns the complete load. |
| A paid student needs to replace an unavailable subject | Use Registrar's revision request. The student can replace only the affected subjects with the same curriculum subjects or approved directed equivalents, subject to all offering checks. This does not reopen unrestricted irregular subject selection. |
| Every eligible offering for a required subject is full | Irregular selection cannot create a seat. Staff must open another valid offering or resolve the case through the existing academic or refund process. Do not silently drop the subject or invent reduced-load approval. |

Choosing a different load is reasonable when the student's academic circumstances and school policy support it. Using Irregular status merely to get around a full section is not a valid capacity solution. Prerequisites and unit limits remain Registrar policy checks because approved rules are not configured for automatic enforcement.

Suggested panel answer:

> We resolve full sections through available offerings or a newly opened section. Regular or Irregular classification follows the student's academic load and recorded treatment, rather than section availability alone. An irregular load still requires available seats and Registrar academic review; it cannot bypass capacity or allow arbitrary substitute subjects.

## Demo rehearsal

Use a separate demonstration environment with fictional records. Do not fill sections or alter payments in the operational database just to prepare the presentation. The capacity in this example is a demonstration value, not a school policy.

### Demonstrate a full group before payment

1. Confirm the configured academic year and semester. Prepare fictional first-year BSTM subjects and a published BSTM 1A group with a small capacity, such as two students.
2. Give two fictional pending or approved enrollments valid recorded assignments occupying the relevant offerings. Check occupancy through recorded assignments rather than relying on the number of student accounts.
3. Submit a third eligible student's enrollment while no other complete group is available. Show the section-assignment hold and blocked payment.
4. As Admin, create, review and publish BSTM 1B for the same program, year and term, with the required subjects, capacity and valid resources and schedules.
5. Show that the third student remains on hold until Registrar records the complete assignments. This is expected behavior.
6. As Registrar, assign the available offerings. Show that the hold clears while enrollment remains pending and unpaid.
7. Complete the existing Cashier payment process, then Registrar approval. Section assignment alone must not approve the enrollment.
8. For a separate new eligible student, submit after BSTM 1B is published and has sufficient seats. Show automatic assignment to the available complete group.

### Demonstrate a paid revision

1. Prepare a separate fictional paid enrollment under review that needs an offering change. Record its enrollment number, payment ID, reference, amount and verified status before the change.
2. As Registrar, request subject replacement and identify only the affected subjects with a clear reason. Do not reject an enrollment merely to demonstrate a correctable section change.
3. As student, choose eligible BSTM 1B offerings, review the selections and explicitly confirm the revision.
4. Show the enrollment returning to Registrar review. Compare the original payment details and payment count; revision must not create another collection.
5. Show that the official program, first-year level and unaffected selections remain attached. A same-subject section change alone does not make the student Irregular; existing load treatment still applies.
6. Complete Registrar approval and inspect the final assigned offerings and COR.

Rehearse both paths before December 3. These are demonstration steps to perform, not a record that live browser acceptance has already passed. Keep fictional before-and-after screenshots as backup presentation evidence.

## Likely panel questions

**Does the system automatically create BSTM 1B when BSTM 1A becomes full?**

No. Staff must arrange and publish its subjects, instructors, rooms, schedules and capacity. Automatic creation would need rules and resources that the system should not invent.

**Why does Registrar not create the section directly?**

The current access model places timetable and offering creation under Admin. Registrar performs section assignment and academic review. If institutional policy requires Registrar creation access, that is a permissions change to evaluate separately; it is not part of the current implementation.

**Why do waiting students need manual assignment after publication?**

Automatic group selection runs at new submission. Existing held enrollments use Registrar's assignment action. There is no background reassignment or automatic waiting-list allocation.

**What if only one subject in BSTM 1A is full?**

For a new submission, the automatic path tries a complete eligible group and does not split the load between groups. If no group fits, Registrar can assign a compatible complete load individually. For a paid enrollment, return only the affected subject and preserve the remaining assignments.

**Does BSTM 1B mean the student changes year level or becomes Irregular?**

No. Both groups are first year. A section change for the same curriculum subject alone does not require Irregular status. Classification still considers the preserved baseline, all assignments and any explicit equivalency or cross-program treatment.

**Can a student take any subject with the same title or units?**

No. It must be the same curriculum subject or an explicitly approved directed equivalency with matching units. Similar titles and equal units alone do not establish equivalency. Ownership, term, activity, capacity, duplicates and schedule checks still apply.

**Does a displayed available seat guarantee admission to that section?**

No. Availability can change before submission. The server checks it again while holding the offering lock. Failed validation does not partially save the requested load.

**Does the student pay again after changing sections?**

No additional collection is created for a valid revision under the current fixed-fee workflow. The original verified payment remains attached. Unit-based fee adjustments would need an approved policy and implementation.

**What happens if all sections remain full?**

An unpaid enrollment stays on hold without payment or a seat reservation. A paid enrollment awaiting revision stays unresolved until an eligible replacement is available or the student explicitly requests refund follow-up. The system does not automatically drop subjects, grant reduced load or defer enrollment.

**Does requesting a refund send money through GCash?**

No. A request is pending follow-up. Cashier records reconciliation only after the actual full refund is handled externally. Partial refunds and automatic GCash refunds are outside the current workflow.

**Does the system automatically enforce prerequisites and maximum units?**

No. Those rules are not configured as approved prerequisite mappings and unit caps. Registrar must review the applicable academic policy before final approval.

**How was this tested?**

The focused run during the December 1 review passed 59 tests with 715 assertions using the dedicated MySQL database `dtc_testing`. It included automatic section assignment, approval validation, enrollment gaps, paid replacement, refund reconciliation and real two-process concurrency checks. This is focused automated evidence, not full-system or live cross-role browser acceptance.

## Verification evidence

The review run used:

```text
php vendor/phpunit/phpunit/phpunit --filter='EnrollmentAutomaticSectionsTest|EnrollmentApprovalLoadTest|EnrollmentGapRegressionTest|EnrollmentSubjectReplacementWorkflowTest|EnrollmentRefundReconciliationTest|EnrollmentAutomaticSectionsConcurrencyTest|EnrollmentReplacementConcurrencyTest|EnrollmentTransitionConcurrencyTest' --no-coverage
```

Recorded result in this session: `OK (59 tests, 715 assertions)`, duration `03:00.180`, PHP `8.4.28`, PHPUnit `12.5.45`. The full regression suite and authenticated browser rehearsal were not run as part of that review. Documentation preparation does not constitute a new test run.

| Claim | Implementation or test evidence |
| --- | --- |
| Admin creates offerings; Registrar assigns sections | [Route access groups](../routes/web.php), [Registrar enrollment controller](../app/Http/Controllers/Registrar/EnrollmentController.php) |
| Automatic assignment tries complete eligible published groups | [Section assignment service](../app/Services/EnrollmentSectionAssignmentService.php), [automatic section tests](../tests/Feature/EnrollmentAutomaticSectionsTest.php) |
| Publication creates offerings without assigning held enrollments | [Timetable service](../app/Services/TimetableService.php); automatic assignment is called by new submission in the [Student enrollment controller](../app/Http/Controllers/Student/EnrollmentController.php) |
| Complete-load validation and current occupancy checks | [Replacement service](../app/Services/EnrollmentSubjectReplacementService.php), [approval tests](../tests/Feature/EnrollmentApprovalLoadTest.php) |
| Paid revision preserves payment and unaffected selections | [Replacement workflow tests](../tests/Feature/EnrollmentSubjectReplacementWorkflowTest.php), [gap regression tests](../tests/Feature/EnrollmentGapRegressionTest.php) |
| Simultaneous last-seat and transition checks | [Automatic assignment concurrency](../tests/Feature/EnrollmentAutomaticSectionsConcurrencyTest.php), [replacement concurrency](../tests/Feature/EnrollmentReplacementConcurrencyTest.php), [transition concurrency](../tests/Feature/EnrollmentTransitionConcurrencyTest.php) |
| Refund is separately reconciled | [Refund reconciliation tests](../tests/Feature/EnrollmentRefundReconciliationTest.php) |

For the broader workflow and outstanding role acceptance, use [enrollment workflow acceptance](enrollment-workflow-acceptance.md) and [draft timetable generation](draft-timetable-generation.md). Those documents include historical results; do not present older counts as a new run.

## Claims to avoid during the defense

- Do not say Registrar currently creates new sections through the application; creation routes require Admin access.
- Do not say the system opens a new group automatically or automatically moves existing waiting students after publication.
- Do not promise a reserved seat merely because an enrollment is on hold or an option displays availability.
- Do not claim automatic prerequisites, unit limits, partial refunds, reduced load, deferral or seat expiry.
- Do not call a pending refund completed or claim the system transfers money externally.
- Do not claim full-system acceptance from the focused 59-test result.

The strongest defense is to show one complete unpaid path and one paid revision path, explain the staff responsibilities accurately, and demonstrate that unavailable capacity cannot be bypassed while verified payments remain preserved.
