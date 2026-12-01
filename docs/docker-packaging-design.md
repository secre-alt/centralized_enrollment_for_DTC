# Docker packaging proposal

Status: approved by the user on 2026-12-01; source packaging implemented.
Container build and live deployment acceptance remain unverified; see docs/docker.md.

## Intended result

Package DTC EMS for development/demos and deployment on a single online server.
Preserve the existing portal, enrollment, payment, document and administrator
workflows. Docker standardizes the server environment; it does not establish
browser compatibility or replace application regression testing.

## Repository findings

- The working tree was clean before inspection.
- Actual dependencies require PHP `~8.4.28` and Laravel `^13.0`; the Laravel 9
  description in AGENTS.md is outdated. Packaging will follow composer.json and
  composer.lock without changing dependency versions.
- Vite 7 has a committed npm lockfile and a JavaScript build entry.
- The existing console kernel schedules slot generation, import cleanup and
  document-payment notification processing.
- The environment template uses database queues, file sessions and file cache.
- Filesystem disks use storage/app, including storage/app/public. Administrator
  backups also live under storage/app. These files must survive image replacement.
- PHPUnit forces the separate dtc_testing database on 127.0.0.1. Container testing
  must not silently replace that isolation or run against the packaged database.
- Docker and Docker Compose are unavailable in the current terminal. Container
  builds and runtime acceptance cannot be verified here yet.

## Approach

Use one application image and Compose configuration, with explicit local and
production environment files. This avoids maintaining separate runtime stacks
for the two requested uses. A development-only Sail setup would not fulfill the
online-server requirement by itself; a cluster platform adds unnecessary scope
for a single server.

Proposed files:

- Dockerfile: PHP 8.4.28 with Apache, required PHP extensions, Composer dependencies
  installed from the lockfile, and assets built in a separate Node build stage.
- .dockerignore: exclude credentials, Git metadata, local dependencies, caches,
  logs, database dumps, operational uploads and unrelated deliverables.
- compose.yaml: application, MySQL, queue worker and scheduler. Use database health
  checks before starting dependent processes; keep MySQL off host ports.
- docker/: Apache configuration serving only public/, PHP settings, a small
  startup script if needed, and secret-free environment examples.
- A production Compose override: HTTPS endpoint with a TLS reverse proxy, exact
  hostname configuration, debug disabled and secure session cookies. Proxy trust
  must be restricted and verified against the current middleware.
- docs/docker.md: local setup, server setup, transfers, upgrades, backups and
  verification commands.
- Focused packaging checks for secret exclusion and safe configuration defaults.

Local defaults expose the website only on localhost. For development, rebuild
after code changes initially; source bind mounts and hot reload are outside the
smallest package unless later needed.

## Data and credentials

Use persistent volumes for MySQL and application storage, shared by the web,
queue and scheduler services as appropriate. Preserve the public storage link.
Do not include the existing .env, real records, student documents or encryption
keys in the image. Do not automatically migrate, seed, import, reset or copy
operational data on startup.

The operator supplies credentials and a stable APP_KEY outside the image. Moving
existing data requires a separately authorized backup/restore operation and the
original APP_KEY. A fresh demo database requires explicit initialization; it must
not receive invented administrator credentials or production data automatically.

## Online deployment requirements

Before going live, the operator must provide the domain, DNS pointing to the
server, TLS access, SMTP configuration, database credentials and backup location.
Keep one queue worker and one scheduler initially, preserving existing retry and
job execution policies. Record storage permissions and shutdown grace periods.
Do not expose private storage through Apache or the TLS proxy.

Persistent volumes are not backups. Document coordinated database and uploaded
file backups, restore verification and preservation of the encryption key.
Do not suggest volume deletion as a routine reset or upgrade.

## Verification and acceptance

1. Validate Compose interpolation without printing real secrets.
2. Build the image and check Composer platform requirements and asset output.
3. Start a disposable isolated stack and verify application boot, database
   connectivity, permissions, public/private file boundaries and persistence.
4. Verify queue execution and scheduler registration using disposable data.
5. Verify local HTTP and production HTTPS behavior, host restrictions, cookies,
   redirects, generated links and upload limits.
6. Verify shutdown/recreation preserves the database and uploaded files.
7. Run relevant application regression checks against dtc_testing only; retain
   explicit manual portal acceptance limits.

Until Docker is available, report static checks separately from build/runtime
verification. No claim of deployment readiness or cross-role acceptance follows
from configuration inspection alone.
