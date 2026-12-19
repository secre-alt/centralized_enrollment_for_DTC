# DTC EMS

DTC EMS is a Laravel 13 enrollment management system for Danao Technological College, with a PHP requirement of `~8.4.28` in `composer.json`. It supports public admissions, accountless entrance examination appointments, enrollment review, verified payment processing, student and alumni self-service, document requests, notifications, reporting, and administrator settings. The interface uses Blade, AdminLTE and shared DTC components with responsive light and dark themes.

## Modules

- **Applicants:** submit an application and documents, track admission progress, respond to revision requests, and recover private examination access by email. Scoped freshmen/new students book and track their physical entrance examination outside the portal; account activation follows a verified, released passing result.
- **Students:** submit or resubmit enrollment, select subjects, submit GCash proof, view payment status and a Certificate of Registration (COR), manage profile details, and book appointments.
- **Alumni:** request school documents and track requests and appointments.
- **Registrar:** review applications and enrollments, confirm admission cases, approve examination bookings, record attendance, record/verify/release examination results, and manage consultation slots, document requests and student progression, subject to assigned permissions.
- **Cashier:** record walk-in payments and verify or reject submitted GCash payments. Only verified/recorded payment marks an enrollment paid.
- **Admin:** manage users, programs, subjects, timetables, settings, reports, audit logs and database backup files; configure examination intake in Academic Settings and manage examinations with assigned permissions.
- **Language preferences:** users can choose English or Tagalog in Profile Settings, or follow the system default selected by an administrator. The public landing page, shared navigation, account-access pages, profile settings, and main staff dashboards are localized; remaining role workflows still need translation.

## Requirements

- PHP **8.4.28 or a later 8.4 patch release** (`~8.4.28`), with the extensions required by Laravel and the installed Composer packages (including PDO MySQL, OpenSSL, Mbstring, tokenizer, XML, Ctype, JSON, and fileinfo).
- Composer 2.x.
- Node.js **20.19+ or 22.12+** and npm (the project uses Vite 7; use a supported Node.js LTS release).
- MySQL 8 or MariaDB 10.4 or later, with a database and user created for this application. Migrations use MySQL-compatible schema features.
- A configured mail transport for activation and application-status emails. Mailpit is convenient for local development.

Run `composer check-platform-reqs` after installing Composer dependencies to check the PHP platform. The exact tested version combination depends on the host; this README does not certify a production environment.

## Local setup

### Windows (XAMPP or Laragon)

1. Install PHP, Composer, Node.js/npm, and MySQL or MariaDB. Ensure the PHP CLI selected in your terminal is the same PHP installation used by the web server.
2. Start the database service and create an empty database, for example `dtc_ems`, using `utf8mb4`.
3. Open PowerShell in the project directory and install dependencies:

   ```powershell
   composer install
   npm ci
   Copy-Item .env.example .env
   ```

4. Edit `.env`: set `APP_NAME`, `APP_URL` (for example `http://127.0.0.1:8000`), database connection values, and local mail settings. Never copy real credentials into source control.
5. Generate the application key and build the schema and reference data:

   ```powershell
   php artisan key:generate
   php artisan migrate --seed
   ```

   `RoleSeeder` also creates a development administrator (`admin@dtc.edu.ph`) with the password `admin123` if that address does not already exist. This is a local convenience only: change that password immediately and never seed this account into a production database. For production, provision an administrator through a controlled, audited process.

6. Start the local server:

   ```powershell
   php artisan serve
   ```

   Visit the address shown by `artisan serve` and keep `APP_URL` consistent with it. Current Blade pages serve CSS/JS directly from `public/css` and `public/js`; AdminLTE asset bundling is disabled in `config/adminlte.php`. These assets do not require a Vite rebuild. For changes to Vite-managed assets, use `npm run dev` during development or `npm run build` for a release.

7. Run background processing in separate terminals:

   ```powershell
   php artisan schedule:work
   php artisan queue:work
   ```

   The scheduler processes examination access, booking approval and activation delivery intents every minute, alongside the existing scheduled tasks. The queue worker handles queued jobs when `QUEUE_CONNECTION=database`, as in `.env.example`; it is separate from the examination delivery command. See [entrance examinations](#admission-and-entrance-examinations) for permission setup before using that workspace.

### Other supported environments

On Linux, macOS, or a container, install the same PHP extensions and database service, then run the Composer/npm, `.env`, key, migration, and build commands above from the project root. Configure the web server document root to `public/`, not the repository root. Configure the process manager/web server to use the intended PHP version. Container setup is documented in [Docker deployment](docs/docker.md); review its services, volumes and environment configuration before use.

### Environment variables

The committed `.env.example` is a local template. At minimum configure:

| Setting | Purpose |
| --- | --- |
| `APP_ENV`, `APP_DEBUG`, `APP_URL`, `APP_KEY`, `APP_TRUSTED_HOSTS` | Environment, error display, canonical URL, encryption key, and comma-separated exact hostnames accepted by the web app. Generate a unique key; keep it secret and stable for the life of the installation. The APP_URL hostname is trusted automatically; add every production alias to APP_TRUSTED_HOSTS. Production APP_URL must use HTTPS. Redact `/portal-activation/{token}` paths from proxy/web access logs. |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | MySQL/MariaDB connection. Use a dedicated least-privilege database user outside local development. |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_TIMEOUT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Outbound email used by application review and account activation. Configure and verify a real mail provider and authorized sender in production. SMTP timeout defaults to 30 seconds. |
| `PORTAL_INVITATION_EXPIRE_MINUTES`, `PORTAL_INVITATION_SENDING_LEASE_MINUTES` | Invitation lifetime (default 10,080 minutes / 7 days; minimum 15 minutes) and resend delivery lease (default 15 minutes). Keep the lease longer than the mail transport timeout; a stale send can be retried by authorized staff. |
| `SESSION_DRIVER`, `SESSION_LIFETIME`, `SESSION_SECURE_COOKIE` | Session storage and cookie lifetime/security. Local HTTP can use false; production HTTPS must use `SESSION_SECURE_COOKIE=true`. `http_only` is enabled and SameSite is `lax` in `config/session.php`. |
| `CACHE_DRIVER`, `QUEUE_CONNECTION`, `FILESYSTEM_DISK`, `LOG_CHANNEL`, `LOG_LEVEL` | Cache, queue, uploaded-file storage, and logs. The shipped defaults are suitable only for simple local use. |
| `LOGIN_RATE_LIMIT_PER_IDENTITY`, `LOGIN_RATE_LIMIT_PER_IP`, `LOGIN_RATE_LIMIT_DECAY_SECONDS` | Optional login throttling overrides. Defaults are 5 attempts per normalized email+IP and 300 attempts per IP per 5 minutes to allow shared campus networks. Use a shared production cache backend so limits apply across application workers. |
| `APPLICATION_SUBMISSION_LIMIT_PER_IP` | Public `POST /apply` attempt limit per source IP per hour (default 5; failed validation requests count too). Refreshing the form does not reset this limit. Applicants behind a shared campus/NAT address share the allowance; distributed requests from different IPs are not covered by this per-IP control. Use a shared production cache backend across application workers. |
| `ADMISSION_EXAM_INTAKE_ENABLED` | Optional fallback when no examination settings are saved. Defaults to false in `config/admission.php`, whose policy list is empty. Configure approved intake through Admin Academic Settings; saved database settings take precedence over this environment value. |

`APP_KEY` must not be regenerated on an existing installation: doing so can invalidate encrypted data and sessions. Do not commit `.env`, credentials, uploaded files, or generated backups.

## Database and seed data

Create an empty database before running migrations. For local development:

```sh
php artisan migrate --seed
```

For a deployed environment, use `php artisan migrate --force` only after taking and checking a backup. The standard `DatabaseSeeder` creates application roles, a sample BSIS program/subjects, and the development admin account described above. Review `database/seeders/DatabaseSeeder.php` and the individual seeders before using `--seed` on any database containing real data. Avoid `migrate:fresh`, `migrate:refresh`, or `db:wipe` on any database that must be preserved.

Examination permissions use the separate `EntranceExaminationPermissionSeeder`, described below; the standard seeder does not invoke it. Examination schema and delivery retry scheduling are additive migrations. Existing applications are not automatically backfilled with examination cases; populated examination history is protected against destructive rollback.

## Tests

The PHPUnit configuration uses a real MySQL-compatible test database named `dtc_testing`, because some migrations alter foreign keys/columns in ways the current SQLite test setup does not support. Create a separate **empty disposable database**. The forced database entries in `phpunit.xml` override `.env.testing`; review those exact values and ensure no cached application configuration redirects the connection before running tests. Tests and browser fixtures can rebuild the disposable schema and erase its contents. Never use the operational or development database.

Run the suite with:

```sh
php vendor/phpunit/phpunit/phpunit --filter=TestDatabaseGuardTest --no-coverage
php vendor/phpunit/phpunit/phpunit --no-coverage
```

Tests use an array mailer, synchronous queue, and array session. Run database suites sequentially because they share `dtc_testing`, including browser fixture runs. The guard checks the actual selected database before destructive statements.

Focused examination and UI checks:

```sh
php vendor/phpunit/phpunit/phpunit --filter='AdmissionSettingsTest|EntranceExaminationSecurityTest|EntranceExaminationWorkflowTest|EntranceExaminationTrackingTest' --no-coverage
node --test tests/js/*.test.cjs
node tests/browser/advising-slot-picker.cjs
php vendor/phpunit/phpunit/phpunit tests/browser/EntranceExaminationBrowserTest.php --no-coverage
```

Browser checks require installed npm dependencies and Microsoft Edge by default. The examination browser harness starts a temporary local server, rebuilds only the guarded disposable database, and exercises public booking, staff approval, tracking and Academic Settings with committed fixtures. It checks mobile/tablet/desktop layouts in both themes and writes screenshots/results under `storage/framework/testing/exam-browser-*`. The browser harness is run explicitly; it is outside the default Unit/Feature suites. Local automated results do not establish production mail delivery or institutional UAT. See the linked implementation and UI reports for dated evidence and remaining checks.

## Accounts and activation

Applicants use the public **Apply** workflow; there is no public student self-registration route. For an examination-required admission case, confirmation and attendance create no portal account. A verified, released passing result creates a pending `new_applicant` account and a durable activation email intent. The existing password-broker setup flow activates an eligible account and verifies its email. Activation, recovery and enrollment writes recheck the saved admission requirement; account roles or password resets do not clear it.

Applications outside the scoped examination path retain the existing approval/setup process, subject to Registrar classification evidence where required. Existing Student/Alumni academic-record invitations remain a separate provisioning path. Students and alumni sign in at `/login`; authorized administrators manage staff accounts and roles. Recovery responses remain generic.

## Admission and entrance examinations

The physical examination workflow applies to freshmen/new students covered by an approved academic-term/program policy. The application retains the case's policy snapshot, so disabling new intake does not waive existing requirements.

1. The applicant submits the public application and required documents.
2. Authorized Admin/Registrar staff verify the classification and documents, then confirm admission for examination without creating an account.
3. The applicant follows private email access to choose an available calendar date and session time, including its venue. The public page uses the portal appointment picker and provides a session dropdown when JavaScript is unavailable.
4. The booking reserves capacity while awaiting Admin/Registrar approval. Applicants track approval, schedule details, attendance and released outcomes without signing in to the portal.
5. Authorized staff record attendance and a draft result, verify it, then release it. Attendance, draft passes and unreleased results do not grant clearance. The configured rule determines whether recorder and verifier must be different people.
6. A released verified pass triggers account activation delivery. Activated applicants continue through the existing enrollment, payment verification and final Registrar approval flow. Official student profile creation remains part of enrollment completion.

### Where to find it

| User | Location |
| --- | --- |
| Applicant | **Check Status** (`/apply/status`) for progress and private email recovery; `/apply/examination` after establishing private applicant access. Reference/email lookup alone does not reveal the detailed schedule or authorize booking. |
| Admin / Registrar | **Entrance examinations** in the permitted sidebar or Applications list, at `/staff/entrance-examinations`. Admission confirmation is on the application review page. |
| Admin | **Settings > Academic > Entrance examinations**, at `/admin/settings/academic#examination-settings-heading`. |

### Configure intake

After applying reviewed migrations, initialize the examination permissions on an authorized installation:

```sh
php artisan db:seed --class=EntranceExaminationPermissionSeeder
```

This grants ordinary examination permissions to existing Admin/Registrar roles, creates no accounts, and grants Cashier no examination-result permissions. Revocation permission is created but must be assigned individually to authorized operators.

In Academic Settings, save the academic year and semester first. Select every program available to new students, choose the approved recorder/verifier rule, enter the approved access-link and applicant-session lifetimes in minutes, then save examination settings. Enable intake only for an approved configuration after operational acceptance. The current settings form supports first and second semester. Missing policy coverage requires Registrar review and does not imply exemption. Intake is disabled by default; saved settings override the configuration fallback.

### Delivery and operating limits

The scheduler runs `admissions:deliver` every minute. Operators can also process due delivery intents with:

```sh
php artisan admissions:deliver
```

Delivery records retain pending, failed and exhausted outcomes, with bounded transport retries and recoverable delivery leases. Permitted staff can retry exhausted delivery from the examination workspace. Mail failure does not undo qualification or create another account. Verify actual SMTP delivery and scheduled recovery in the deployment environment.

Applicant cancellation/rescheduling, retakes, confirmed-admission reversals, correction of verified/released results and post-activation revocation remain unavailable pending approved rules. Contact the Registrar for review; examination actions do not automatically refund payments or erase academic history. Detailed architecture, migration notes and dated acceptance evidence are in the [examination implementation report](docs/entrance-examination-implementation-2026-12-08.md).

## Enrollment and payment rules

Enrollment records use `pending`, `approved`, or `rejected`. Students submit an enrollment and pay first; the Cashier records walk-in payments or verifies GCash proof before the enrollment enters the Registrar review queue. Only a verified payment sets `is_paid`; the Registrar can then approve or reject the selected subjects. Approval plus verified payment completes enrollment and creates the student record. Rejected enrollments retain Registrar feedback in `remarks`; students can submit another enrollment after an unpaid rejection. If a paid enrollment is rejected, the Cashier records refund follow-up without changing the original verified payment or receipt. A new payment for the same student and term stays blocked until the Cashier confirms a full external refund, enters its reference, and records the amount equal to the original payment. Partial refunds do not release the block; the system does not initiate or attest to the external refund itself. Do not manually mark an enrollment paid to bypass verification.

### Full classes and alternative section assignments

If one or more selected classes are full, the Registrar may assign an available offering of the same curriculum subject in another section. For example, a BSTM first-year student whose BSTM 1A class is full may take that subject with BSTM 2A, even when its day, time and instructor differ. The offering must be active, belong to the enrollment's academic term, have available capacity and fit the student's complete schedule. Matching subject names alone do not establish the same curriculum identity; a different curriculum subject requires an explicitly approved directed equivalency.

This changes only the subject's class assignment, preserving the student's official program and year level. A section change alone does not make the student Irregular; classification is calculated from the complete load, preserved baseline and approved equivalency treatment. This is not permission to take an unrelated second-year subject early. Prerequisite eligibility and academic-load exceptions require approved school rules; do not assume automated enforcement where those rules are not configured.

New submissions use automatic complete-group assignment where possible; otherwise, a Registrar section-assignment hold blocks payment until the required sections are assigned. Final academic approval still requires verified payment. For an already-paid enrollment returned for subject replacement, the student confirms eligible replacements and resubmits for Registrar review while the original verified payment remains attached. The student may instead request a full refund; the Cashier records and confirms the external full refund through the existing reconciliation process. See [enrollment workflow and acceptance](docs/enrollment-workflow-acceptance.md) and [subject replacement rules](docs/paid-enrollment-subject-replacement-plan.md).

## Timetables and class assignments

Admins manage schedules from **Timetables**, with separate destinations for creating drafts and managing rooms and instructors. Programs & Subjects remains the curriculum workspace. Drafts support manual editing, generated suggestions, CSV import/export and PDF export. Room availability previews check the edited load without saving assignments or reserving rooms; saving and publishing still enforce server-side checks.

Publishing a reviewed timetable creates live class schedules and subject offerings. Published timetables are read-only in this workspace. Eligible student submissions can receive a complete matching group automatically; otherwise, Registrar must assign the complete load before payment is enabled. COR views and PDFs show recorded section assignments, including mixed-section loads.

See the [timetable guide](docs/draft-timetable-user-guide.md) for scheduling and publication rules (its opening navigation still describes the previous Programs & Subjects location), [room preview behavior and verification limits](docs/timetable-room-preview.md), and [published schedule editing audit](docs/published-schedule-edit-audit.md).

## Workflow documentation

- [Admission and entrance examination implementation](docs/entrance-examination-implementation-2026-12-08.md)
- [Examination tracking fix plan](docs/entrance-examination-tracking-fix-plan-2026-12-14.md)
- [Portal advising appointments](docs/advising-appointments.md)
- [Design system](docs/design-system.md)
- [UI/UX remediation and verification](docs/ui-ux-remediation.md)
- [Enrollment workflow and acceptance checklist](docs/enrollment-workflow-acceptance.md)
- [Paid enrollment subject replacement](docs/paid-enrollment-subject-replacement-plan.md)
- [Payment history enhancements](docs/payment-history-enhancements.md)
- [Payment reports](docs/payment-reports.md)
- [Personal payment history exports](docs/personal-payment-history-exports.md)
- [Deployment and rollback guide](docs/deployment-and-rollback-guide.md)

These documents describe behavior and verification requirements; they do not establish live acceptance for every role or deployment.

## Production deployment checklist

These are deployment requirements, not steps verified against a live server:

- Deploy a reviewed release and install exact Composer dependencies (`composer install --no-dev --optimize-autoloader`). Deploy directly served `public/css`, `public/js` and vendor assets with the release. Frontend dependencies are recorded in `package-lock.json`; use `npm ci` followed by `npm run build` when the release includes Vite-managed assets.
- Set `APP_ENV=production`, `APP_DEBUG=false`, the correct HTTPS `APP_URL`, and a protected, persistent `APP_KEY`. Do not expose `.env`, source files, logs, SQL dumps, or private uploads through the web root.
- Set `APP_TRUSTED_HOSTS` to a comma-separated list of exact production hostnames (including any aliases). `TrustHosts` also accepts the host in `APP_URL`; it rejects other Host headers. Keep `APP_URL` set to the canonical HTTPS hostname.
- Terminate HTTPS correctly and set `SESSION_SECURE_COOKIE=true`. Use a suitable production session/cache backend and restrict cookie domain/path as needed. Keep HTTP-only and SameSite protections enabled.
- Login uses server-side rate limits, account status checks and session revocation. There is currently no reCAPTCHA integration; CAPTCHA environment keys do not enable a challenge. Verify valid login, throttling and rejection of invalid Host headers in staging.
- Use a dedicated least-privilege database account, strong unique credentials, network restrictions, and regular tested backups.
- Configure real outbound email and verify application, Student/Alumni portal invitation, and document-request delivery. Portal invitation delivery is synchronous so the Registrar receives an accurate sent/failed result; failed deliveries are recorded for retry. Document-request emails are queued after the related database write commits. With `QUEUE_CONNECTION=database`, migrate the `jobs` table and run a supervised `php artisan queue:work`; monitor `failed_jobs` and use `php artisan queue:retry` for recoverable delivery failures. With `QUEUE_CONNECTION=sync`, mail is sent during the request after commit and transport errors are logged without undoing the saved action.
- Apply both examination migrations before serving dependent code, including the delivery retry schedule migration. Initialize reviewed permissions, run the Laravel scheduler every minute, verify `admissions:deliver` recovery, and accept the scoped policy/mail/browser flows before enabling new intake. Keep existing case requirements enforced during rollback; an older approval path that bypasses cases is not a safe rollback.
- Redact applicant access tokens, activation/reset tokens and secret-bearing query strings at proxy/web logging boundaries, including `/apply/examination/access/{token}`. Private links must not enter logs or shared screenshots.
- Cashier GCash payment alerts use authenticated database polling (5-second interval) so no broadcast server, extra environment variables, or queue worker is required. Deploy `public/js/cashier-notification-polling.js` with the application and apply the notification event-key migration before enabling the updated app. The navbar remains database-backed and recovers after temporary polling/network failures.
- Set writable ownership/permissions only for Laravel's `storage/` and `bootstrap/cache/` as required by the web/PHP process. Do not make the whole project writable or world-writable.
- Configure log retention/monitoring and alert on mail, database, storage, and backup failures.
- From the release directory, after environment changes run `php artisan config:clear`, verify the deployment environment values, and then run `php artisan config:cache`; restart long-running PHP workers so they load the new configuration. Run database migrations with `php artisan migrate --force` after backup. Then run `php artisan route:cache` and `php artisan view:cache`. Confirm custom routes can be cached before relying on route caching in the target release.
- Verify Host filtering in staging: requests with each listed hostname and the `APP_URL` host should work; a request sent with an unrelated `Host` header should be rejected by the application/web stack.
- Verify the web root points to `public/`, directly served assets are present, any enabled Vite bundle exists under `public/build`, and all application URLs use HTTPS.
- Provision administrator accounts securely; do not use the seeded local default administrator in production.
- Test login, role access, application email, enrollment, Cashier verification, COR access, private upload access, and restore procedure in a staging environment before release.

## Backups and recovery

The Admin backup page creates SQL files under `storage/app/backups/` and provides authenticated downloads. The current web restore endpoint intentionally rejects uploaded files; it does not import SQL. The built-in dump implementation and storage location are application-specific and should not be treated as a complete disaster-recovery service without validating them for the target database/version and data size. Keep independent encrypted/off-site backups and test restoration.

### Protecting backup data

- Restrict the Admin backup page and downloaded SQL files to trusted administrators. SQL backups contain personal data and must be encrypted at rest and in transit, access-controlled, and retained according to institutional policy.
- Back up the database and private uploads in `storage/app/` (including `storage/app/payment-proofs`, application documents, and generated backups) using an approved server-side backup tool. Back up public uploads in `storage/app/public` as well. The repository does not configure an external object store or automated file-backup service.
- Do not restore a database by opening or executing arbitrary uploaded SQL/text files. Treat any incoming dump as untrusted until its source and integrity are verified by the system owner.

### Offline restore outline

1. Obtain the dump from the approved protected backup store; verify its recorded source, date, integrity/checksum, and authorization with the system owner. Do not use a file uploaded through the application.
2. Provision an isolated compatible MySQL/MariaDB instance and an empty target database. Restrict access and preserve a separate backup of the target before replacing any data.
3. Have an authorized database operator inspect and restore the verified dump using the database vendor's approved administrative tooling, with credentials supplied securely (not embedded in a command saved to shell history). The web application does not provide a restore command or support arbitrary SQL imports.
4. Restore matching private/public uploaded files from the corresponding trusted backup. Restore the matching protected `APP_KEY` and environment configuration; do not expose these files publicly.
5. Validate migrations/schema, representative records and relationships, file availability/permissions, login and role access, mail configuration, payment/enrollment views, and logs in the isolated environment. Compare counts/checksums with the backup where practical.
6. Only after owner approval, point the application to the recovered environment, rebuild Laravel caches, and monitor it. Keep the pre-restore copy until the recovery is accepted.

Test this procedure in staging; the repository does not include a dedicated database restore utility or an automated uploaded-file backup system.

## Troubleshooting

- **Composer reports missing extensions/platform requirements:** enable the required extension in the active PHP CLI configuration and run `composer check-platform-reqs`. XAMPP's web PHP and terminal PHP can use different `php.ini` files.
- **Database connection or migration fails:** confirm the DB service is running, the database exists, credentials/port are correct, and the configured account can create/alter tables. Check `php artisan migrate:status`; do not try destructive `fresh` commands on existing data.
- **Tests connect to the wrong database:** inspect `.env.testing` and the DB values in `phpunit.xml`; create and use only the dedicated disposable `dtc_testing` database.
- **Activation/application email is missing:** verify the configured SMTP/provider host, port, encryption, credentials, sender authorization, and `APP_URL`; inspect `storage/logs/laravel.log` and provider delivery/bounce logs. Local `.env.example` points to Mailpit by default, which must be running to capture local mail.
- **Examination access/activation email is missing:** also inspect recent delivery records in the examination workspace and confirm the scheduler runs `admissions:deliver`. Exhausted attempts require an authorized retry; a passing draft or an unreleased result does not trigger account activation.
- **Examination intake remains disabled:** open Admin Academic Settings. Saved examination settings take precedence over `ADMISSION_EXAM_INTAKE_ENABLED`; configure the current term, all offered programs and approved policy values before enabling. Disabling intake does not remove obligations from existing cases.
- **Login/session loops or sessions do not persist:** check `APP_KEY`, session backend availability, writable `storage/framework/sessions` (for file sessions), correct HTTPS/proxy configuration, and cookie secure/domain settings. A secure cookie will not be sent over plain HTTP.
- **Missing CSS/JS:** check that the directly served files under `public/css`, `public/js` and `public/vendor` were deployed. If Vite bundling is enabled, install npm dependencies and run `npm run build` (or `npm run dev` locally), and deploy its manifest and bundles.
- **Uploads or backups fail:** ensure the PHP process can write the required `storage/` subdirectories, check free disk space and PHP upload limits, and confirm private files are not being placed under a public web directory.
- **Stale pages/routes/config after deployment:** rebuild the appropriate configuration, route, and view caches for the current release and restart long-running PHP/queue processes as required by the host.

## Useful commands

```sh
php artisan route:list
php artisan migrate:status
php vendor/phpunit/phpunit/phpunit --no-coverage
php artisan admissions:deliver
php artisan schedule:list
php artisan schedule:work
npm run build
```

## Appointment schedule generation

Configure operating weekdays, Registrar's office hours, breaks, slot duration, capacity, and booking window from **Registrar > Appointments > Office Schedule & Closures**. Class suspensions do not close appointment availability; only a confirmed office closure does. The generator does not create slots until a valid schedule is saved.

After deploying this feature, back up the database and apply the additive migration:

```sh
php artisan migrate --force
```

Generate slots immediately or inspect the configured scheduler:

```sh
php artisan appointments:generate-slots
php artisan schedule:list
```

The Laravel scheduler generates upcoming slots daily at 00:10 in `Asia/Manila`. Production must invoke Laravel's scheduler every minute, for example:

```cron
* * * * * cd /path/to/dtc-ems && php artisan schedule:run >> /dev/null 2>&1
```

On Windows local development, run `php artisan schedule:work` in a dedicated terminal. The generator is safe to rerun and leaves existing/manual slots and appointment history intact. Review pending appointments after recording a closure; affected students are notified, and their bookings/payment records are not automatically cancelled or refunded.

## Security settings and changed-email verification

Apply migrations before serving the updated application (`php artisan migrate --force` in a backed-up production deployment). The additive `email_verification_required` column preserves existing account activation workflows. Changing an existing user's email clears verification and requires a signed link sent to the new address before normal account access resumes. Profile corrections, verification, required password changes, and logout remain available. Verification links require the recipient's authenticated session; sign in to the matching account before opening the link.

Admin security settings are enforced on the server through `App\Support\SecuritySettings`. Password minimums are 8-32 characters, symbols are optional, inactivity is 5-1440 minutes, and login attempts are 3-20 per normalized email/IP pair per configured login window. Older password-length settings below 8 are treated as 8. The effective inactivity limit is the shorter of the saved setting and `SESSION_LIFETIME`. Notification polling cannot renew inactivity. Saved settings are read from the database on subsequent requests, including existing sessions; they are not copied into Laravel's configuration cache.

Login keeps its independent IP-wide budget. Password recovery has a shared budget of 20 requests/IP/minute and 5 requests/email/IP/minute; Laravel's existing per-account mail cooldown remains. Applicant setup pages allow 30 requests/IP/minute. Recovery responses remain generic, and no account-wide lockout is introduced by the new limits.

For multiple application servers, configure a shared persistent cache (`CACHE_DRIVER=redis`, for example) and shared session storage (`SESSION_DRIVER=redis` or `database`) with the same application key and cookie settings. File cache/session storage only coordinates requests on one server. Never use the `array` cache driver in production: its counters do not persist between requests. These deployment properties still require staging verification. No new environment variables or dependencies are required.
