# Run DTC EMS with Docker

This package runs the existing application with PHP 8.4.28/Apache, MySQL 8.4,
one database queue worker and one scheduler. The production override adds Caddy
HTTPS. PHP and application dependencies are fixed by the Dockerfile and lockfiles;
MySQL, Node, Composer and Caddy tags receive updates within their selected major
versions. Test image updates before adopting them on a live server.

Docker Desktop with Linux containers is suitable for a Windows/macOS demo.
A Linux server needs Docker Engine and Docker Compose **2.24.4 or newer**.
Use a supported Docker installation for the host architecture; this package has
not been built or tested on ARM. End users only need a browser.

## Local setup

Run commands from the repository root. A downloaded source archive must first be
extracted. This setup uses `.env.docker`, not your existing Laravel `.env`.

PowerShell:

```powershell
Copy-Item docker/local.env.example .env.docker
```

Linux/macOS:

```sh
cp docker/local.env.example .env.docker
chmod 600 .env.docker
```

Fill in `APP_KEY`, `DB_PASSWORD` and a different `MYSQL_ROOT_PASSWORD` in the file.
For a NEW installation, run this command three times to generate random values:

```text
docker run --rm php:8.4.28-cli php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
```

Prefix the APP_KEY value with `base64:`. The database passwords need no prefix.
Use single quotes around these values in the environment file. For transferred
data, use the ORIGINAL application key instead; do not generate a replacement.
Keep the key and credentials in a private password manager or secret store.

```text
docker compose --env-file .env.docker config --quiet
docker compose --env-file .env.docker build
docker compose --env-file .env.docker up -d db --wait
```

For a **new, empty database only**, explicitly initialize its schema:

```text
docker compose --env-file .env.docker run --rm --no-deps --user www-data app php artisan migrate --force
```

For an existing database, restore the approved snapshot first, then review pending
migrations. Do not run seeders against existing records. No migrations, seeders,
imports, key generation or administrator creation run automatically on startup.

Start the system:

```text
docker compose --env-file .env.docker up -d
docker compose --env-file .env.docker ps
docker compose --env-file .env.docker logs --tail=100 app queue scheduler
```

Open **http://localhost:8080**. The default binding is local to this computer.
`MAIL_MAILER=log` records outgoing mail in container logs and does not send it;
those logs can contain private activation/reset links. Configure real SMTP when
actual delivery is needed. The initial empty database has no accounts or academic
catalog; see the fresh-install section below or restore an approved demo snapshot.

For another port, update BOTH `APP_PORT` and the port in `APP_URL`.
Code is baked into the image: rebuild after editing source, then recreate all
three application services. Hot reload and source bind mounts are not configured.

```text
docker compose --env-file .env.docker build
docker compose --env-file .env.docker up -d --force-recreate app queue scheduler
```

## Fresh-install administrator

Do this only in a newly initialized, private installation. The existing local
RoleSeeder creates a known default password, so do not use it as an administrator
provisioning procedure. Instead open an interactive console:

```text
docker compose --env-file .env.docker run --rm --no-deps --user www-data app php artisan tinker
```

Enter the following PHP statements. The console prompts for an email and a hidden
password; no password is embedded in these instructions or shell history. Use a
new email, because `create()` must not replace an existing user's credentials.

```php
(function () {
    $io = new \Symfony\Component\Console\Style\SymfonyStyle(new \Symfony\Component\Console\Input\ArgvInput, new \Symfony\Component\Console\Output\ConsoleOutput);
    $email = $io->ask('Administrator email');
    $password = $io->askHidden('Strong administrator password');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !is_string($password) || strlen($password) < 16) { throw new \RuntimeException('Use a valid email and a password of at least 16 characters.'); }
    \Illuminate\Support\Facades\DB::transaction(function () use ($email, $password) {
        foreach (['admin', 'registrar', 'cashier', 'new_applicant', 'student', 'alumni'] as $role) { \Spatie\Permission\Models\Role::findOrCreate($role, 'web'); }
        $admin = \App\Models\User::create(['name' => 'Administrator', 'email' => $email, 'password' => \Illuminate\Support\Facades\Hash::make($password), 'status' => 'active']);
        $admin->assignRole('admin');
    });
})();
exit
```

Configure institutional settings and approved programs/curricula through the
existing workflows. This package does not invent academic rules or import demo
records. On a server, complete this initialization before exposing the application
publicly; use a private maintenance window or restrict ingress during setup.

## Online server

Copy source and Docker configuration to the server without the local `.env`,
operational storage, backups or credentials. Use `docker/production.env.example`
as the server's `.env.docker`. Set real `DTC_DOMAIN`, `TLS_EMAIL`, SMTP credentials,
database secrets and APP_KEY. Do not reuse demo secrets. DNS must point at this
server, and inbound TCP ports 80/443 must be available to Caddy. Never publish
MySQL port 3306.

All production commands MUST include both Compose files, including `run`, `exec`,
`up`, `stop` and upgrades. The override removes the local HTTP port, forces
production/debug-off/secure-cookie settings and derives APP_URL from DTC_DOMAIN.

```sh
cp docker/production.env.example .env.docker
chmod 600 .env.docker
# Edit the file and supply real values before proceeding.
docker compose --env-file .env.docker -f compose.yaml -f compose.production.yaml config --quiet
docker compose --env-file .env.docker -f compose.yaml -f compose.production.yaml build
docker compose --env-file .env.docker -f compose.yaml -f compose.production.yaml up -d db --wait
```

Initialize or restore the database and uploads while web/queue/scheduler are still
stopped. Use the same explicit initialization procedure above, adding
`-f compose.yaml -f compose.production.yaml` immediately after `--env-file .env.docker`
to every command. Then:

```text
docker compose --env-file .env.docker -f compose.yaml -f compose.production.yaml up -d
docker compose --env-file .env.docker -f compose.yaml -f compose.production.yaml logs --tail=100 proxy app queue scheduler
```

Caddy obtains/renews certificates and redirects HTTP to HTTPS. Its certificate
state is persistent. Laravel trusts forwarded headers only from `172.30.90.2` on
the dedicated `172.30.90.0/24` proxy network; the app has no host port in this mode.
If that subnet conflicts with a host/VPN network, change the subnet, proxy address
and app TRUSTED_PROXIES together before startup. Do not set TRUSTED_PROXIES to `*`.
Do not place another proxy/CDN in front without reviewing proxy/client-IP handling.

The Compose file maps only the application settings it needs, so the database root
password is not passed to the application. If enabling optional integrations or
changing limits from `.env.example`, explicitly add their environment mappings in
the shared Compose environment. Editing your host Laravel `.env` has no effect on
the containers. SMTP settings also need to match any settings stored by the app.

## Transfer existing records and uploads

Moving data is separate from building the image. Stop source writes and background
workers, take a consistent database snapshot plus `storage/app`, and preserve the
original APP_KEY. Include private documents, proofs, institutional images and
administrator backups; copying only `storage/app/public` loses private records.
Do not send student/payment data through source archives or public file sharing.

Use the approved offline database restore procedure against the target container's
MySQL, with the correct credentials. A server/operator can copy an approved SQL
snapshot into the db container and import it using its MySQL client; do not invoke
the test suite, migrate:fresh, rollback or web restore to transfer data. Restore
into an empty target and verify it before changing the source system or DNS.

For uploaded files, the following commands use a `source-storage-app` directory
containing the CONTENTS of the source's `storage/app`. Start a temporary app
container to attach its volume (it does not publish ports):

```text
docker compose --env-file .env.docker run -d --no-deps --name dtc-storage-transfer app sleep infinity
docker cp ./source-storage-app/. dtc-storage-transfer:/var/www/html/storage/app/
docker exec dtc-storage-transfer chown -R www-data:www-data /var/www/html/storage
docker rm -f dtc-storage-transfer
```

On production, add both `-f` flags as described above. The temporary container is
removed, while the storage volume remains. Source snapshots and files must stay
outside the source/image build context. Keep the source system available for
recovery until target counts, receipts, documents and role access are verified.

## Backups and upgrades

Volumes preserve data when containers are recreated. They do not replace backups.
Keep COMPOSE_PROJECT_NAME stable to continue using the same volumes. Changing DB
password variables does not change users in an already initialized MySQL volume;
use the approved MySQL credential-rotation procedure.

For a coordinated backup, put the app into maintenance mode, stop queue/scheduler,
and wait for outstanding requests to finish. Take a database dump and a storage/app
archive while writers are stopped. Example commands below are for the local stack;
on the server include both Compose files.

```text
docker compose --env-file .env.docker exec --user www-data app php artisan down
docker compose --env-file .env.docker stop queue scheduler
docker compose --env-file .env.docker exec db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysqldump --no-tablespaces --single-transaction -u"$MYSQL_USER" "$MYSQL_DATABASE" > /tmp/dtc-backup.sql'
docker compose --env-file .env.docker cp db:/tmp/dtc-backup.sql ./dtc-backup.sql
docker compose --env-file .env.docker exec db rm /tmp/dtc-backup.sql
docker compose --env-file .env.docker exec --user www-data app tar -czf /tmp/dtc-storage-app.tar.gz -C /var/www/html/storage app
docker compose --env-file .env.docker cp app:/tmp/dtc-storage-app.tar.gz ./dtc-storage-app.tar.gz
docker compose --env-file .env.docker exec app rm /tmp/dtc-storage-app.tar.gz
docker compose --env-file .env.docker exec --user www-data app php artisan up
docker compose --env-file .env.docker start queue scheduler
```

The backup shell commands above are intended for a POSIX server shell. On Windows,
use a supported WSL shell for those commands to preserve shell quoting. Copy the
database dump and storage archive to a private off-server backup destination and
back up APP_KEY separately. Never commit them. Verify that each command succeeds;
on failure keep maintenance enabled until the failure is understood. Backups can
contain sensitive records and must have restricted permissions. Test restores
in a separate isolated project before relying on them.

For upgrades, back up first, retain the previous image tag and source version,
set a new IMAGE_TAG, then build. Stop writers during deployment. Review migrations
and run `php artisan migrate --force` explicitly as www-data using the new image
with `run --rm --no-deps`, then recreate app/queue/scheduler together. Preserve
APP_KEY and volumes. Do not attempt schema rollback as an automatic image rollback.
Resolve migrations using the established recovery procedure.

Stop the system with `docker compose --env-file .env.docker stop` (plus production
flags on a server). **Do not use `down -v` or volume pruning:** these delete data.

## Verification status and checklist

Packaging tests can run on the full developer repository (the deployment-only
source ZIP and runtime image omit the test suite):

```text
php vendor/phpunit/phpunit/phpunit --filter=DockerPackagingTest --no-coverage
```

They check selected build-context exclusions, persistent/private Compose settings,
production overrides, startup safety and actual Laravel proxy behavior. They are
not a Docker build or a live server test. PHPUnit's MySQL configuration remains
dedicated to `dtc_testing` on 127.0.0.1, and must not be repointed at `dtc`. The
runtime image intentionally omits development dependencies and the test suite.

Before acceptance on a disposable Docker stack, verify:

- Compose configuration validation and full image build, including platform
  requirements, package discovery and Vite output.
- Landing/login pages and all role portals; both themes and responsive widths.
- Queue mail execution, failure handling and registered scheduled tasks:
  `exec --user www-data app php artisan schedule:list`.
- Correct public upload URLs, private proof/document protection and upload limits.
- Recreating containers preserves records, uploaded files and encryption behavior.
- Online HTTP redirects, valid HTTPS, secure cookies, CSRF forms, generated links,
  signed links and client-IP throttling. Unknown hosts and spoofed forwarded
  headers must not bypass protection.
- A coordinated backup restores both database and documents on an isolated stack.

Docker was unavailable during initial packaging, so image builds, service startup,
backup/restore commands and live browser/HTTPS acceptance are unverified until
executed on a Docker host. No existing records were migrated by preparing this
package.

Initial local checks on 2026-12-01: the Unit suite passed (17 tests, 116
assertions), including five packaging tests. PHP syntax, targeted Pint, shell
syntax and entrypoint checks passed. Vite assets built with the native config
loader into an isolated test directory; the default loader was blocked by a
Windows sandbox parent-directory access restriction. The full 862-test regression
run was attempted and interrupted after substantial slowdown and a Windows
pipeline error; it did not complete and provides no full regression acceptance.

References: [Compose readiness](https://docs.docker.com/compose/how-tos/startup-order/),
[persistent volumes](https://docs.docker.com/engine/storage/volumes/),
[official PHP images](https://hub.docker.com/_/php).
