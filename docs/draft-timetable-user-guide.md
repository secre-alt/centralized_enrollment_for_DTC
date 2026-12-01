# How to use draft timetables

Use this guide to prepare a real timetable, publish its subject offerings and make them available for enrollment. Timetable management currently requires an **Admin** account; Registrar handles students waiting for section assignment.

## Prepare and publish a timetable

1. **Open the workspace.** Log in as Admin, open **Programs & Subjects**, select the program and find **Draft timetables**.

2. **Check the academic term and subjects.** Confirm the displayed school year and semester. New drafts use the configured term automatically. The program must already have curriculum subjects for the selected year and semester. A saved draft keeps its original term.

3. **Set up rooms.** Expand **Manage resources → Add room**. Enter the actual room name, seat capacity, facility type and active status, then click **Save room**. Use one record per physical room; rooms are shared across programs.

4. **Set up instructors.** Under **Manage resources → Add instructor**, enter the instructor name, active status and availability for each day, then click **Save instructor**. Leave both times blank for a day when the instructor is unavailable. Reuse existing resource records instead of creating duplicates.

5. **Create the group draft.** Expand **Create manually**. Choose the program and year level, enter a student group such as **BSTM 1A**, enter its actual group size, select **Normal draft — configured resources**, choose the latest class end and click **Create draft**. Group size must fit the rooms used. In BSTM 1A, `1` means first year and `A` identifies the group.

6. **Enter teaching requirements.** In the subject editor, set each subject's **Instructor**, **Meeting days**, **Minutes per meeting** and **Required facility**. Use approved teaching requirements; do not calculate contact hours from units alone. `MWF` means Monday, Wednesday and Friday; `TTH` means Tuesday and Thursday.

7. **Generate the schedule.** Click **Generate suggestions**. The system attempts to place classes using the recorded requirements, resources and availability. Generating again replaces previous suggestions, so use **Save draft** when you want to retain manual adjustments.

8. **Resolve subjects needing attention.** Check every **Needs attention** message. Adjust the instructor, meeting days, room, start or end time as needed. Check room capacity, facility and instructor availability. Keep the noon–1 PM lunch break free. The current model uses one time block repeated on the selected meeting days; it does not support split morning/afternoon meetings for one offering.

9. **Save and review.** Click **Save draft**. Inspect the saved subject assignments, including days, times, rooms and instructors. Resolve every issue and save again. An unresolved suggestion does not necessarily mean another room is needed; a manual schedule adjustment may fit.

10. **Publish the saved version.** Under **Publish reviewed schedule**, tick **I reviewed the saved timetable, teaching requirements and resource details**, then click **Publish saved timetable**. Publication checks the saved timetable again against current resources and offerings. If blocked, correct the reported issue and save before retrying.

11. **Check the published result.** Confirm that the timetable is published and its offerings have the correct group, term, subjects and capacity. Publication creates live subject offerings. Published timetables cannot be edited, cleared or regenerated through this workspace; verify the saved version carefully before publishing.

## Continue through enrollment

12. **Use the published group.** A new eligible enrollment submission can automatically receive its complete selected load from an available published group matching its program, year and term. Automatic assignment does not split the load across groups. If no complete group fits, the enrollment waits for Registrar assignment and payment stays blocked.

13. **Assign students already waiting.** As Registrar, open the held enrollment in the existing enrollment review screen and use **Assign sections** to record a valid complete load. Publishing a timetable alone does not clear existing holds. Successful assignment releases payment but leaves the enrollment pending and unpaid.

14. **Complete payment and academic approval.** Cashier records or verifies the enrollment payment through the existing flow. Registrar then performs final academic review and approval. Check the student's assigned timetable and final COR. Publication or section assignment alone does not approve enrollment.

## Open BSTM 1B when BSTM 1A is full

1. As Admin, return to **Draft timetables → Copy timetable**.
2. Choose the normal BSTM 1A timetable as the source and enter **BSTM 1B** as the new student group. Enter the new group size, or leave it blank to reuse the source size.
3. Click **Copy to new draft**. Program, year, mode and latest class end come from the source. The new draft uses the configured academic term; the semester must match the source.
4. Review the copied assignments. They are checked again and may conflict with BSTM 1A. Adjust times, rooms or instructors as needed, then save and publish using steps 8–11 above. Copying does not modify the source timetable.
5. Have Registrar assign existing held enrollments to available offerings. New submissions can use BSTM 1B automatically when the complete load fits.

Both BSTM 1A and BSTM 1B are first-year groups. A same-subject section change alone does not make a student Irregular. Available seats and academic eligibility are still required.

For an already paid enrollment needing a section change, Registrar uses **Request subject replacement** and the student confirms eligible replacements. Preserve the verified payment; do not create another enrollment or collect another payment merely to move sections. See the [enrollment defense guide](enrollment-section-defense-guide.md).

## Optional starting methods

- **Try demo:** choose program and year, then click **Try demo**. It generates a fictional sample for practice. Demonstrations cannot be published; copying a demo retains demonstration mode. Use a separate normal draft for live offerings.
- **Import CSV:** choose program, year, group, group size and **Normal draft**. Download the CSV template, keep its headings and subject IDs, and fill in the schedule. Configure rooms and instructors first; their columns accept resource IDs or configured names. Include every curriculum subject exactly once, use supported meeting-day codes and 24-hour `HH:MM` times. Upload it, click **Preview CSV**, inspect issues and click **Save draft**. Continue with review and publication. Preview alone saves no draft or offering.
- **Export or clear:** open **CSV and draft tools** on a saved timetable. Export downloads saved schedule data. **Clear draft schedule** requires confirmation and removes schedule assignments from an unpublished draft; use it only when intentionally rebuilding that schedule.

For scheduling rules and technical details, see [draft timetable generation](draft-timetable-generation.md). These instructions follow the current templates and controllers; a live authenticated walkthrough remains to be rehearsed.
