# Security baseline — OWASP ASVS 5.0 Level 2

<!-- QUALIFIED-20261219-START -->
## Current verification - 19 December 2026

Batch 2b accessibility corrections and SEC-06 notification navigation are locally qualified. The latest qualified complete PHP gate passed **992 tests / 14,492 assertions**; JavaScript **112 passed** and the production build passed. Applicable Cashier, role, examination, public-feedback and shared-modal gates passed. Raw accessibility warnings and incomplete automated observations retain their documented manual-review limits. **16 findings remain open/partial (7 P1, 7 P2, 2 P3).** The Apache access-log correction under SEC-04 passed its fresh local regression (992 tests / 14,492 assertions); other logging layers remain unverified, so the finding stays partial/open. SEC-02 remains an institutional release blocker. Production approval remains withheld. Historical observations below are retained as dated evidence.

[Current findings](findings-closure-register.md), [Batch 2b qualification](evidence/implementation-20261217/batch-2b-local-qualification.json), [SEC-06 qualification](evidence/implementation-20261217/batch-3-sec06-local-qualification.json), [SEC-04 progress](evidence/implementation-20261217/batch-3-sec04-report.md).

<!-- QUALIFIED-20261219-END -->

<!-- IMPLEMENTATION-20261217-START -->
## Current execution - 18 December 2026

**DTC EMS. Batch 2 locally qualified; production approval withheld.** The user authorizes all remaining dependency-ordered batches without routine approval stops. Batch 0 has conditional local acceptance; REL-03 remains historically closed. UI-01's proposed rename is superseded: retain DTC EMS. Earlier NO-GO/status paragraphs below are historical and are superseded only for authorized local corrective work. [Current findings register](findings-closure-register.md).

**Batch 1 local gates passed:** 984 PHP tests / 14,363 assertions, 112 JavaScript tests, production build, financial/migration/concurrency qualification, Cashier 12 width/theme states, six-role 60 checks and original examination 140 checks. SEC-01 and the additional REL-04/FIN-01 are locally closed. REL-01 operational migration and REL-02 actual runtime/staging transition remain partial. Retained startup/interrupted failures have no exclusive causal explanation; neither assertions nor original worker deadlines were relaxed. [Qualification](evidence/implementation-20261217/batch-1-local-qualification.json). Payment rollback must retain the compatible nullable schema **and null-safe callers**; restoring the demonstrated old caller can return HTTP 500. Never invent dates to reinstate NOT NULL. [Rollback limits](evidence/implementation-20261217/batch-1-report.md).

**Batch 2 local gates passed:** targeted **39 tests / 384 assertions**; complete PHP **991 tests / 14,421 assertions**, native **1:23:54.941**, peak **168 MiB**; JavaScript **112**; production build **64 modules**. All 984 prior case identities remain, plus seven explicit feedback cases. Source hashes match and full sampling is uninterrupted (maximum gap 30.334 seconds). Six-role recheck: **60 states/four security boundaries**; examination recheck: **140 original states**, with saved-record assertions. The new actual public-shell gate passes **24 keyboard/resize/backdrop states** and **36 inline/modal/toast states** at all six requested widths in both themes, with **zero violations in 36 raw axe scans**. Minimum measured text contrast is **5.91:1** for inline/modal errors and **6.32:1** for toast text. UX-01, A11Y-01 and A11Y-09 are locally closed. Six existing login assertions retain their fields/messages/limits and now target Laravel's named signin bag. [Root causes, files, red/green evidence and limits](evidence/implementation-20261217/batch-2-report.md), [qualification/preservation](evidence/implementation-20261217/batch-2-local-qualification.json), [case identity proof](evidence/implementation-20261217/batch-2-full-inventory.json).

All 6,954 starting files are accounted for by the final Batch 2 preservation check; existing changes are restricted to the reviewed source/lock/report allowlist, with no missing or unexpected files. Existing entrance-examination UI files and prior raw evidence remain preserved. No operational migration/data repair, infrastructure/credential change, staging deployment, Git staging or commit was performed. The environment hash comparison is to a separately dated later observation, not an invented initial checkpoint.

**23 findings remain open/partial. Batch 2b is next; no later application batch is complete.** SEC-02 remains an institutional release blocker: no approved MFA/recovery policy/provider. Known authenticated accessibility findings, external deployment/data/recovery requirements, remaining corrective batches, final randomized regression, staging, manual assistive-technology checks and institutional acceptance remain outstanding. Passing these scoped local gates establishes neither whole-site WCAG/ASVS conformance nor production readiness.
**SEC-02 (P1) remains OPEN: institutional release blocker.** The user explicitly confirmed that no approved MFA/recovery policy or identity provider exists and requested this disposition. [Recorded decision](evidence/implementation-20261217/institutional-decisions.json). DTC must approve affected roles, enforcement and enrollment rules, recovery evidence/authority, lost-factor handling, exceptions and account-revocation responsibilities before the corresponding authentication changes can be accepted. These are decisions needed, not invented institutional rules. Existing authentication remains in force. No MFA, recovery-provider integration, breached-password service or ASVS authentication conformance is claimed. Independent corrections continue.

<!-- IMPLEMENTATION-20261217-END -->


<!-- REL03-STATUS-START -->
## Authorized REL-03 prerequisite: review result

**REL-03 (original P2): CLOSED after automated gates. Batch 0 recommendation: NO-GO. Production approval withheld.**

Polling remains authenticated and scoped to its recipient; it cannot restore remembered authentication or renew inactivity. Foreground remember restoration and expiry/logout cookie cleanup remain covered. Legacy stored logins without an idle marker use the existing expiry path. Validation excludes password fields, _token and token from automatic old input. File/array drivers are exercised; database/Redis/cookie-driver runtime qualification remains outstanding.

Root cause: ordinary session saves age flash and let an older poll overwrite newer form feedback. Only the two named polling routes now load without saving or renewing the session; foreground behavior and downstream security controls remain active. The remember-cookie and legacy idle-marker guards preserve expiration. No operational records, dependency lockfiles or entrance-examination UI files changed.

All 2,529 captured files are accounted for and all 430 prior evidence files remain byte-identical. Detailed commands, counts, failures, memory/time, browser artifacts, before/after proof and modified-file inventory: [regression report](regression-verification-report.md), [results](evidence/phase2/closure/rel03-results.json), [preservation](evidence/phase2/closure/rel03-preservation.json), [architecture](evidence/phase2/closure/rel03-architecture.md).

Four historical worker failure causes remain unproven independently of REL-03. Earlier sections below are historical evidence; this disposition supersedes their REL-03/open-count status. Review this correction and the remaining worker evidence gap before authorizing further work.

<!-- REL03-STATUS-END -->

Baseline begun 14 December; continued 15 December 2026, Asia/Manila. **ASVS L2 conformance is not established.** See [master findings](master-audit-report.md) for exact reproduction, role/page, source, cause, solution, dependencies and acceptance. No penetration test against production or live authenticated accounts was performed.

## Requirement coverage

The [253-row matrix](evidence/asvs-level-2-matrix.csv) includes all Level 1 and Level 2 requirements from the pinned [official ASVS 5.0.0 CSV](https://github.com/OWASP/ASVS/blob/v5.0.0/5.0/docs_en/OWASP_Application_Security_Verification_Standard_5.0.0_en.csv). Level 3-only requirements are outside the requested baseline. The [official project](https://asvs.owasp.org/) identifies 5.0.0 as the stable release published May 30, 2025. The source CSV is retained with OWASP attribution; matrix notes are audit observations, not a reproduction of the standard's full requirement text.

Each requirement has a status. Most remain not tested or partially verified; technology-specific applicability still needs explicit review. No requirement is marked N/A simply because it was not encountered. There is no ASVS percentage-pass score.

## Confirmed gaps

| Finding | Evidence | Scope |
| --- | --- | --- |
| SEC-01, P1 | `composer-audit.json`: 16 advisory records in four locked production packages | Dependency exposure confirmed; each application exploit path not established. |
| SEC-02, P1 | Password-only login; shared password rules lack common/breached-password screening | V6.3.3/V6.2.4/V6.2.12 fail in repository scope. Symbols are optional/off locally; mandatory symbols would need reconciliation with V6.2.5. |
| SEC-03, P1 | `http-headers.json`; no shared CSP/framing/nosniff policy in inspected app/Docker config | Local response failures for V3.4.3/4/6; actual HTTPS/HSTS/proxy policy untested. |
| SEC-04, P1 | `docker/apache.conf:28` combined logging + token-bearing routes | Capability path/query values are included by this log format; no actual production leak incident asserted. |
| SEC-07, P1 | `event-list.txt`, auth controller/provider and role middleware | Application lacks structured auth-outcome/denial event coverage; external SIEM behavior unknown. |
| SEC-05, P2 | Host-only Secure/HttpOnly/Lax local session cookie has no `__Host-` prefix | V3.3.3 unmet locally; deployment topology requires review. |
| SEC-06, P2 | Legacy GET `notifications.read` calls `markAsRead` | V3.5.3 gap; owner check is present, effect limited to notification state. |

The online npm advisory response reports zero advisories; it does not audit separately served CDN/vendor assets. Composer validation and platform requirements passed. Neither advisory absence nor syntactic correctness establishes application security.

## Controls with partial supporting evidence

- Route groups enforce authentication/roles; entrance-examination commands additionally require explicit permissions and active accounts. Empty `AuthServiceProvider::$policies` is not itself an authorization vulnerability because ownership/state checks reside in controllers/services.
- CSRF middleware, normalized login IP/identity throttles, password broker expiry, session regeneration, status/credential revocation, inactivity handling and email-change verification are implemented. Polling does not renew user inactivity.
- Portal financial/academic requests derive owners from authenticated accounts; secondary staff roles must not broaden portal scope. Existing tests cover foreign IDs, mixed-role ownership and exports.
- Uploads have server type/size checks and private local storage; protected download controllers authorize access. SVG/PDF/malware scanning, deployed ACLs, CDN/proxy caches and retention are not fully verified.
- Monetary reports use integer centavos and scoped identity; CSV export has formula protections and PDF generation disables remote fetching and embedded PHP. Some parser/package advisories remain open.
- Blade escaped output and DOM text APIs are common. Selected raw Blade sites were reviewed: two email cases use `nl2br(e(...))`; the toast site JSON-encodes its value. A raw-output match was not automatically called XSS. Compiled menu/config attributes in the AdminLTE overrides were inventoried separately; full context/DOM/parser fuzzing remains unperformed.
- Backup uploads are rejected. The offline procedure, not arbitrary uploaded SQL, owns recovery. Web export consistency remains REC-01.
- PWA worker caches only the public offline notice, not portal pages, proofs, tokens or receipts.

## Unperformed security acceptance

Threat model/data classification; every endpoint/method/ownership permutation; all uploads and hostile document corpora; timing/enumeration analysis; session fixation/replay across deployment nodes; dependency exploitability triage; forged host/forwarded-header tests at the actual proxy; TLS/certificate/HSTS; key rotation/escrow; least-privilege database identities; malware/retention policy; log tamper resistance/alerts; network egress controls; SBOM/container/OS vulnerability scanning; external integrations; institutional risk acceptance.

The initial live browser audit blocked all non-GET/HEAD requests. All mutation/invalid-command tests use `dtc_testing` with synthetic records and array mail. No real GCash refund, production credential attack, mail delivery or infrastructure setting change occurred.
