# Docker Packaging Implementation Plan

> Execute inline in this workspace. The user approved implementation; repository
> instructions prohibit delegation, commits and operational data changes.

**Goal:** Package the existing system for local demos and one online server.

**Architecture:** One PHP/Apache image built from locked dependencies and Vite
assets. Compose runs MySQL, web, queue and scheduler; a production override adds
Caddy HTTPS and trusts only its fixed private address.

**Tech stack:** PHP 8.4.28, Laravel 13, Node 22 build stage, MySQL 8.4, Compose v2.

**Spec:** docs/docker-packaging-design.md (approved 2026-12-01).

## Constraints and review focus

- Preserve workflows and existing dependency versions; do not seed or migrate on
  startup. Do not copy operational storage or credentials into an image.
- Keep MySQL private and persist storage across all application processes.
- Trust forwarded headers only from the production proxy, with no public web
  container port in production. Verify trusted and untrusted requests without DB.
- Require explicit secrets and preserve APP_KEY across upgrades/transfers.
- Docker is unavailable here; static checks cannot establish runtime acceptance.

## Tasks

- [x] Add PHPUnit packaging checks for build-context exclusion, Compose safety,
  startup behavior and trusted proxy handling. Run and observe missing-file failure.
- [x] Add Dockerfile, allowlisted build context, Apache/PHP settings and startup
  script. Preserve file permissions and public storage link without copying data.
- [x] Add base and production Compose files, environment examples, TLS config and
  optional trustedproxy config using the framework's existing config hook.
- [x] Add setup, data transfer, backup, upgrade and acceptance instructions.
- [x] Run focused tests, syntax/whitespace checks and applicable regression tests;
  record actual results and container-runtime limitations.

## Execution notes

No worktree, commits or sub-agents: user authorized changes in this shared
workspace and explicitly disallowed delegation. The only pre-existing untracked
file is the approved design proposal. No operational database action is needed.

Verification: Unit suite passed (17 tests, 116 assertions), including five
packaging tests. PHP syntax, targeted Pint, shell/entrypoint checks passed. Host
Vite build passed using native config loading after the default loader encountered
a sandbox access restriction. Full suite attempted (862 tests) but interrupted
after severe slowdown and a Windows pipeline error; no full regression claim.
Docker was unavailable, so build, services, HTTPS and recovery remain unverified.

Ruling: add a deployment-only source ZIP and checksum under deliverables/docker;
include translations and source/build inputs, never operational data or secrets.
