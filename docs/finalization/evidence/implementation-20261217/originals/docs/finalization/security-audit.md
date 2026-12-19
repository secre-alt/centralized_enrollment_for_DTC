# Security baseline — OWASP ASVS 5.0 Level 2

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
