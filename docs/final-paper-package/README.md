# DTC EMS final-paper evidence package

Updated 21 December 2026 (Asia/Manila). This package supports manuscript revision; it is not an approved final manuscript or a production-readiness certificate.

## Start here

1. Read `CHAPTER-4-UPDATE.md` for the latest recorded technical results and `SUBMISSION-CHECKLIST.md` for remaining submission decisions.
2. Use `02-current-verification/CAPSTONE-MANUSCRIPT-ALIGNMENT.md` for Chapters 1–5, implemented requirements, architecture and policy boundaries.
3. Cite `02-current-verification/FINAL-REGRESSION-REPORT.md`, the method-level `REGRESSION-TEST-MATRIX.csv`, and the failure register together. Passing PHP runs do not erase browser failures or open findings.
4. Use `02-current-verification/schema.json` and `PHYSICAL-ERD.mmd` for the December test schema. Browser evidence is under its `browser/` folder; distinguish authenticated synthetic-account journeys from standalone rendered fixtures.
5. Use `03-paper-materials/` for the available editable flowcharts and reviewed wireframes, with PDF counterparts. Their existing dates and review limits still apply; they were not revalidated against every December workflow.

## Evidence dates and versions

| Collection | Identity and purpose | Limits |
|---|---|---|
| `01-historical-evidence/` | Preserved original capstone collection, tested commit `af2691c617fc8539736bede239df73275abd408c` | Its 857-test/109-JavaScript-test results, 51-table schema, screenshots and Chapter 4 drafts describe that older build. Do not present them as December results. |
| `02-current-verification/` | Recorded 20–21 December qualification, base commit `e391ff4b9d9403a8f00519263e78390d4ae6db29` plus the recorded candidate patch/source hashes | Latest available regression evidence, not a fresh test of the current checkout. Verdict remains NO-GO for local system freeze. |
| `03-paper-materials/` | Existing flowcharts and reviewed wireframes | Design/documentation artifacts, not live UI acceptance or approved requirement numbering. See wireframe review notes. |

The historical collection is preserved without rewriting its results or internal hash manifest. Its remaining-evidence checklist and drafts must be read with the newer report. The 20 October 2026 evaluation of 261 students concerns the earlier deployed system; it does not validate the December candidate. No new survey, formal UAT, signatures or approved statistical interpretation scale is supplied.

## Packaging and provenance

This update reorganizes and packages existing evidence. It does not change application behavior, execute database migrations, rerun application tests, edit an unavailable manuscript, or recapture interfaces. `PACKAGE-PROVENANCE.json` records the packaging checkout separately from the tested candidate. `FILE-INVENTORY.csv` and `SHA256SUMS.txt` cover every packaged file except the checksum manifest itself.

The latest source collection was checked against its original ZIP sidecar and internal hashes before inclusion. Executable evidence helpers, SQL helpers, Python caches and nested ZIPs are omitted from the paper package. `02-current-verification/SOURCE-SHA256SUMS.txt` is the original collection's manifest, including files intentionally omitted here; use the root manifest to verify this package. Repository paths in reports are source references, not promises that application code or tooling is bundled. Runtime source hashes identify the tested code but do not establish that the packaging checkout was tested.

Database data directories, application environments, dependencies, uploads and live session stores are not included. Existing evidence screenshots are retained as previously collected synthetic evidence; no new image-by-image privacy or visual acceptance review was performed in this update.

Rebuild from the repository with `python docs/final-paper-package/build-package.py`. The output is `DTC_EMS_Final_Capstone_Evidence.zip` with an external `.sha256` sidecar. Original evidence and document sources remain in the repository.
