# DTC EMS: Batch 0 acceptance decision

17 December 2026, Asia/Manila. Candidate: main / 337ba62adac40cb09dfa55f6f63f6ae6d506669b, with preserved uncommitted changes. See [starting checkpoint](starting-checkpoint.json).

**Conditionally accepted for continued local corrective implementation under the latest explicit user authorization. Production approval remains withheld.** The previous NO-GO recommendation remains valid historical evidence of its earlier authorization boundary; it no longer prevents authorized local work.

## Bounded historical investigation

| Historical case | Classification | Evidence and limitation |
| --- | --- | --- |
| Replacement last-seat: both workers did not reach the required wait | Unreproduced historical failure | Original deadlines retained. Controlled rerun proves two independent database lock waits; later two full suites and seeded random suite pass. Cause not established. |
| Manual placement transition: missing two-worker wait proof | Unreproduced historical failure | Same current lock-wait evidence and unchanged assertions; no demonstrated application invariant failure. Infrastructure/harness cause not proven. |
| Block placement transition: missing two-worker wait proof | Unreproduced historical failure | Same evidence limits; host CPU/memory correlation cannot establish causation. |
| Duplicate approval: workers exceeded completion deadline | Unreproduced historical failure | Current controlled completion and all three qualified full runs pass unchanged deadlines. Historical cause undetermined. |

Evidence: [controlled worker disposition](../phase2/closure/rel03-qualified-worker-disposition.json), [qualified results](../phase2/closure/rel03-results.json), and their individual JUnit/event/resource files. No new retry was needed to reconsider already completed evidence. Workers invoke academic services directly and do not pass through notification polling. No test assertion, deadline or academic service was relaxed.

The separate historical inactivity-expiry response overlapped a confirmed standby interval. Process-scoped awake requests and uninterrupted sampling address that known verification interruption risk; they do not explain the four worker failures above. Residual risk: reproduce and investigate any recurrence before accepting an affected batch. Do not label the unexplained failures as fixed infrastructure or proven application corruption.

## Preservation and verified starting point

All 1,695 entries in the final REL-03 manifest match current bytes. The new checkpoint accounts for 6,954 tracked/untracked files, including accumulated prior evidence; the earlier 2,529-file and 430-evidence preservation claims are historical checkpoint scopes, not new totals. Original 958 case identities and 18 added regression cases remain preserved by REL-03 evidence. Two full 976-test suites and seeded random 976-test suite, 112 JS cases, build, three 140-check exam runs and 60 role checks are verified historical candidate results, not newly executed tests.

REL-03 remains closed; do not implement it again without a regression. UI-01 retains original P2 history but its proposed rename is superseded by the user instruction to retain DTC EMS. No operational data, settings, infrastructure, credentials or deployed application are changed by this decision.

## Next work and acceptance limits

Proceed through authorized batches with targeted and mandatory regression gates. Target MySQL 8.4, staging/TLS, real provider mail, assistive technology, recovery, institutional policy/UAT and evaluated-version provenance remain separate acceptance requirements. Policy/external prerequisites must be explicitly dispositioned; they must not be invented or mistaken for production approval.
