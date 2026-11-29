# Deployment and rollback guide

Prepared 2026-11-29. **Procedure only: no deployment, backup, restore, migration or rollback was executed during this audit.** Host, storage, supervisor and backup products are not supplied; named owners must fill in their approved commands and paths during rehearsal. Do not run placeholders or recovery SQL against an operational database.

This guide extends [the existing offline recovery policy](security/backup-restore.md) and [framework rollback cautions](audit/ROLLBACK_PLAN.md). It does not authorize destructive actions. Use [readiness gates](production-readiness-checklist.md) and [institutional UAT](user-acceptance-testing.md) before approving cutover.

## Change record and release prerequisites

Record change ID, institution/change approver, release engineer, DBA, security reviewer, communications/on-call owner, maintenance window/timezone, exact candidate and previous immutable artifact identifiers, migration ledger, target engine/runtime, recovery point, approved RPO/RTO, smoke-test owners, and rollback decision deadline. All are currently unassigned. RPO/RTO are institutional decisions; do not invent them from test timing.

Production prerequisites are signed six-role UAT, target-engine migration and real lock-wait acceptance, workload/security review, usable verified backups, successful isolated restore, rehearsed compatible rollback, and production configuration validation. Resolve blockers before the window. No development seeders, test fixtures or PHPUnit database tests may target deployment records.

The working directory currently contains extensive uncommitted implementation and test changes. It is not a reproducible release artifact. Have the authorized maintainer prepare a reviewed versioned artifact without discarding any local changes. This audit does not stage, commit or publish it. Include reviewed code, `composer.lock`, frontend lockfile, generated build assets and directly served `public/css`/`public/js` files; Vite does not replace the latter. Exclude `.env`, sessions, logs, test artifacts and private uploads from distributable web assets.

Build with the lockfiles on the approved PHP/Node toolchain; never `composer update` or `npm update` during production cutover. Example build checks for the release engineer, in an isolated build/rehearsal workspace:

```text
composer install --no-dev --prefer-dist --optimize-autoloader
composer check-platform-reqs --no-dev
npm ci
npm run build
```

These are not commands run by this audit. Dependency scripts may bootstrap Laravel; provide only approved build configuration, fence integrations and review scripts first. Record dependency audit results and artifact hashes. Validate web/worker/scheduler runtime parity and web root `public/`. Do not ship development dependencies/server, public hot-file references or a local `.env.example` as production configuration.

## Independently managed backup procedure

The Admin SQL download is an export convenience, not the primary recovery mechanism: `BackupController` reads tables sequentially without a consistent snapshot, buffers the complete dump, and generates unsigned SQL including destructive restore statements. It does not back up private files or encryption keys. Do not use its completion flag as evidence of a recoverable institutional snapshot. Uploaded SQL restore is intentionally rejected by the web application.

1. DBA selects an engine-compatible consistent backup method using approved tooling, with a protected credential store/client configuration; never place passwords in process arguments, transcripts or tickets. Document treatment of triggers/events/routines, schema/constraints, character sets and point-in-time logs where supported. Verify the backup identity has only necessary privileges.
2. Back up the database and durable files as one documented recovery point. Include all required `storage/app` private proofs/application documents/import originals and any configured remote-storage equivalents, public uploads, and relevant application configuration inventory. Preserve data/key relationships. Do not back up replaceable caches as authoritative data.
3. If consistency across DB references and files cannot be guaranteed online, schedule a controlled write pause for web, workers, scheduler, imports and other writers; finish in-flight operations and capture the paired snapshot. A web maintenance page alone does not stop background writers. Record the time and recovery boundary.
4. Store backups encrypted in restricted storage separated from the application host; maintain institution-approved retention and offsite/immutable copies, capacity alerts and access logs. Keep encryption keys/APP_KEY and required previous keys in separate protected escrow with tested recovery access. Rotation must not invalidate historical ciphertext/backups.
5. Generate a signed manifest with artifact identity, timestamp/timezone, engine/version, migration ledger, database/file checksums, file counts and recovery-log coordinates as applicable. Protect signing material and verification manifest independently from uploaded/application-writable files. A hash shipped beside an untrusted file does not prove provenance.
6. Verify successful completion, signature and sampled readability, alert on failures, and record operator/evidence. Independently schedule this process: the current application scheduler has no signed backup job. Restrict or expire redundant downloaded SQL copies according to approved retention; never expose them beneath the public storage link.

## Restore verification in an isolated environment

1. Authorize a rehearsal/change record and verify backup origin against the independently protected signature/manifest. Stop on missing provenance or checksum failure. Restore only with approved DBA tools into a fresh isolated target whose resolved server/database/storage identities have been verified by two operators.
2. Fence outbound email, payments, webhooks, queue consumers and scheduler before restore. Use distinct secrets/hostnames and access controls. An operational data copy requires privacy approval and anonymization where appropriate; never allow copied jobs to contact real recipients.
3. Restore database and matching files with compatible runtime/engine settings and approved escrowed keys; record elapsed time and operator. Do not expose keys or data in logs. Validate schema, migration ledger, engines, indexes, foreign keys, charset, isolation and file ACLs.
4. Compare baseline counts/hashes, orphan checks, document bundle identity, integer-centavo collection/refund totals, receipt references/verification actors, release/claiming records, academic histories and appointment date/time/lifecycle history. Confirm private files resolve for authorized owners and reject foreign access.
5. Run non-destructive smoke workflows against this disposable environment, plus appropriate guarded automated tests only on a separate `dtc_testing` connection. Test decryption/login, protected downloads, mail to sandbox, workers/scheduler and repeat-operation integrity. Do not let a test suite erase the restored acceptance dataset.
6. Measure recovery time and actual recoverable point against approved RTO/RPO; have DBA, Cashier and Registrar sign reconciliation. Store sanitized evidence, then securely retire the rehearsal copy according to retention. A successful dump command without this drill is not recovery acceptance.

## Deployment sequence and hold points

| Step | Action | Required hold-point evidence |
| --- | --- | --- |
| 1 | Confirm signed readiness/UAT, immutable candidate/previous artifacts, approved pending migrations and rollback compatibility. Notify authorized users of window. | Release authority go/no-go and rollback deadline recorded; unresolved critical gate means stop. |
| 2 | Validate target host/DB identity read-only, disk space, runtime, secrets/permissions, TLS/proxy, durable files and worker/scheduler configuration. | Two-person environment check; no credentials printed; test config absent. |
| 3 | Take verified recovery copy and signed paired file snapshot; establish write boundary. Enter approved maintenance/restricted access, drain requests, stop/pause all writers safely. | No in-flight collection/release/import; worker queues and paused identities recorded; rollback recovery point verified. |
| 4 | Place candidate in a separate release directory; attach protected shared config/files; set least necessary ACLs. Never overwrite private data or replace APP_KEY. | Artifact hash and filesystem/public-root verification; previous release retained. |
| 5 | Review `php artisan migrate:status` on the explicitly confirmed target. Apply only approved pending migrations through controlled deployment tooling (`php artisan migrate --force` only after this gate). No fresh/reset/rollback/seed commands. | Representative upgrade rehearsal already passed; backup valid; additive/compatibility effects and output reviewed by DBA. No new migration is proposed by this audit. |
| 6 | Activate release atomically using approved host tooling. Build candidate-specific configuration/route/view caches after validating secrets/config; test supported cache commands in rehearsal. | No old cached test URL/DB or stale assets; schema/artifact compatibility verified. |
| 7 | Restart/reload managed PHP and workers onto candidate, keeping writes restricted for smoke tests; configure one effective scheduler with shared locks where applicable. | Actual processes reference intended release/runtime; old workers drained, no duplicate scheduler or lost outbox processing. |
| 8 | Perform smoke tests below, review errors/locks/mail/queue and historical/financial invariants. | Registrar/Cashier/IT sign checks; any integrity failure triggers incident and rollback decision. |
| 9 | Release authority opens access; resume approved jobs/scheduler and monitor through approved busy period. | Record cutover time, monitoring owner, alert thresholds and post-release reconciliation. Do not claim completed UAT from smoke alone. |

Cache, maintenance, service-manager and atomic-switch commands are host-specific and must be rehearsed. Do not run `optimize:clear` indiscriminately on a shared cache while old live workers depend on locks. Avoid duplicate notifications when replaying queues; preserve event/operation identity and audit records.

### Cutover smoke checklist

- Correct HTTPS host, login/logout and role navigation; denied foreign/staff-only URL; no debug output or public private-file access.
- Owner portal history/COR and protected receipt/proof download with private cache headers; existing verified payment and historical schedule match baseline.
- Approved disposable consultation: catalog/availability, one booking/reschedule and failed-full-slot preservation; no document/payment created. Verify historical-slot guard and consultation notification destination without disturbing real appointments.
- Independent document submission/assessment, authorized sandbox payment verification and walk-in release using disposable records only; no appointment prerequisite, duplicate collection or repeated release. Obtain approved synthetic fixture plan before financial smoke writes.
- Current term/enrollment availability and paid-revision history visible; reports reconcile expected baseline plus expressly recorded smoke transactions.
- Sandbox/live-approved delivery test as authorized; actual worker and outbox scheduler progress, failure monitoring, correct slot-generation/cleanup schedule and timezone.
- Desktop/mobile and light/dark essential pages, validation/modal focus, chart online/fallback and no blocking browser errors.

## Rollback and recovery decision tree

Stop admission of new writes if an integrity/security failure appears. Capture protected diagnostic evidence and a verified copy of current state before changes. Do not delete or rewrite payments, receipts, release history or lifecycle events to make the old version work. Record affected transactions and reconcile with institutional owners.

**Code-only rollback:** use the previous tested immutable artifact only when it is compatible with the current schema, keys, stored values and queued payloads. Pause/drain all writers, switch artifact atomically, refresh its approved caches, restart its matching workers/runtime, execute smoke checks and resume with approval. Retain current data and audit trail. Switching a Git branch alone does not restore vendor dependencies, generated/direct assets, config caches or workers. The old Laravel 9 reference branch is historical context, not an approved supported recovery target.

**Database/file recovery:** if schema/data incompatibility or corruption prevents code rollback, invoke the authorized offline recovery incident process. Do not run migration `down()` or import a downloaded SQL file as a routine rollback. DBA and institution must explicitly approve the recovery point, downtime and treatment of all post-point writes. Securely preserve current DB/files/log coordinates; identify new applications, payments, receipts, releases and appointments before restore. Restore paired signed artifacts using the validated procedure, then reconcile/replay only approved legitimate transactions without duplicates. A restore can lose later transactions and cannot undo external money movement; Cashier must reconcile separately. If safe recovery/reconciliation is uncertain, remain restricted and escalate rather than invent records.

Record rollback cause, decision time/authority, artifact and recovery identities, data preserved/lost/reconciled, smoke/reconciliation results and reopening authorization. Post-incident review updates this runbook with actual host commands and measured timings.

## Current unperformed requirements

No approved production topology, maintained target DB rehearsal, live secret/TLS/mail/worker validation, realistic-load report, signed recovery drill, previous compatible artifact rehearsal or institutional UAT signatures is attached. These are release blockers until evidenced, not tasks silently completed by this guide.
