# Police Connect – Kosovo deployment readiness

**Status: not deployed; not approved for operational police use.** This document records the initial local checks performed on 2026-11-08, the report-response email migration applied locally on 2026-11-14, and a gated deployment procedure. No production host, domain, credentials, DNS, SSL certificate, backup service, or institutional authorization has been supplied or configured.

For this phase, Laravel Boost was added as a development dependency and its Claude Code guidelines, skills, and MCP configuration were installed as required by the repository setup instructions. The local `.env` was not changed, no production key was generated, no server or DNS was touched, and no database migration was run. This directory has no Git metadata, so generated or modified files cannot be compared with a tracked baseline here.

## Readiness report

### Ready or verified locally

- Laravel Framework **13.40.0**, PHP **8.3.28**, Composer **2.10.1**, Node.js **24.12.0**, npm **11.6.2**.
- `php artisan db:show` connected to local MySQL **8.4.3**. The project database is `police_connect` with 103 tables reported by Laravel; the local MySQL instance contains multiple unrelated databases and uses the `root` account. Do not reuse this shared local server or account for production.
- Composer platform requirements pass; PHP has `pdo_mysql`, `openssl`, `fileinfo`, `mbstring`, `ctype`, `tokenizer`, `xml`, `curl`, `dom`, and `session`.
- `composer.lock` and `package-lock.json` exist. Vite 8 builds the frontend; `npm.cmd run build` succeeded during this audit.
- At the 2026-11-08 audit, `php artisan migrate:status` reported all 13 then-existing project migrations applied on the configured local database. The report-response email-delivery migration was applied locally on 2026-11-14 using its explicit path; production schema and backup status remain unverified.
- Automated tests and `composer audit` were not run during this audit. The tests use SQLite `:memory:` as configured in `phpunit.xml`; run the suite and MySQL integration checks in staging before launch.
- `.env` is ignored by `.gitignore`; `.env.example` contains development defaults and no actual secrets. The local `.env` is configured as `APP_ENV=local`, `APP_DEBUG=true`, and `APP_URL=http://localhost:8000`; its existing key is local-only and must not be copied to production.
- Police and community attachments are written to Laravel's private `local` disk and downloaded through authenticated controller actions. Do not expose `storage/app/private` or create a public symlink to it.
- The health endpoint is Laravel's `/up` route. This workspace has no `.git` directory, Git remote, or CI workflow at present; preserve it as an unaudited working copy until added to a private source repository.
- Official police and community report responses enqueue a database job to send a privacy-limited email. In-app notifications remain synchronous. Broadcasting is not configured. SMTP/provider delivery and supervised queue-worker operation still require environment setup and verification.

### Requires configuration or correction

- Production readiness is still unverified: the configured local DB is a shared local MySQL instance, and no isolated staging database has been supplied. Although all 13 project migrations are applied locally, a migration backup, schema review, and MySQL staging verification remain launch gates.
- The current local environment's debug mode is enabled, URL is localhost, mailer is `log`, and queue driver is `database`. These are not verified production settings.
- Password recovery and a general administration dashboard are not implemented. Public registration creates the default user role (it does not accept a role field); privileged role assignment must remain a trusted operator action. Role and municipality isolation still require staging authorization tests and security review.
- No production secrets manager, database backup, upload backup, monitoring, queue worker, scheduler, web server, HTTPS, or security headers have been configured.
- The workspace root is not a Git repository; an audited private source repository and repeatable release process are prerequisites for CI/CD.

### Requires external details or approval

- Hosting provider, server region, private database endpoint/credentials, sender domain and email provider.
- A registered domain and its DNS access.
- Formal institutional authorization, legal/privacy review, approved data residency and retention, operational ownership, and an independent security assessment before any real citizen or police information is used.
- Written approval of production migration changes after review and a verified pre-migration backup.

## Recommended hosting architecture

Use a managed Laravel-capable application platform (or a managed VPS control plane) with a **separate managed MySQL 8.0+ database**, private encrypted object storage for uploads, managed TLS, and off-host backups. Prefer a private network between the app and database, automated security updates, SSH access for deployment commands, and a staging environment. This reduces routine server administration while retaining the Laravel CLI needed for releases. Do not select a region or provider for sensitive records until institutional data-residency approval is obtained.

Initial sizing is an estimate, not a capacity guarantee:

- Staging/prototype: 2 vCPU and 4 GB RAM for the app; small separate database instance; at least 20 GB system disk. Load-test before expanding.
- Production pilot after approvals: begin around 2–4 vCPU and 4–8 GB RAM for the app and a separate managed database sized from load tests. Keep uploads and backups on private object storage, not the web root.
- PHP 8.3 or later (within the Laravel 13 support range), Composer 2, and PHP extensions including `pdo_mysql`, `openssl`, `fileinfo`, `mbstring`, `ctype`, `tokenizer`, `xml`, `curl`, `dom`, and `session`.
- MySQL 8.0+; staging should match the production MySQL version. The local instance is MySQL 8.4.3.
- Node.js 24 LTS (the checked local version) and npm for the Vite build only. Node is not required on the serving host when built assets are part of the release.

Scale the estimate using observed PHP-FPM concurrency, database load, storage growth, and an upload/load test. Do not deploy real records to the local Laragon environment.

## Environment and secrets

Create production configuration in the hosting secret manager or an untracked server-side `.env`; never add real values to source control, deployment logs, screenshots, or this document. The checked `.env.example` remains a local-development template, not a production configuration.

Set at least the following values on the host; angle-bracketed values are placeholders:

```dotenv
APP_NAME="Police Connect – Kosovo"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<your-domain>
# Generate once on the target host/secret manager only when no key exists.
APP_KEY=<unique-production-key>

DB_CONNECTION=mysql
DB_HOST=<private-mysql-host>
DB_PORT=3306
DB_DATABASE=<production-database>
DB_USERNAME=<least-privilege-database-user>
DB_PASSWORD=<secret-manager-value>

LOG_CHANNEL=daily
LOG_LEVEL=warning
SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
CACHE_STORE=file
FILESYSTEM_DISK=local
MAIL_MAILER=<approved-delivery-mailer>
BROADCAST_CONNECTION=log
```

For a fresh deployment with no existing key, generate it once on the server using `php artisan key:generate` while the secret file is secured. Never regenerate a key for an existing deployment: doing so invalidates encrypted data and sessions. If the host injects secrets, store the key there rather than printing it in terminal output.

File-backed sessions and cache are suitable only for a single app instance. For multiple instances, configure and test a shared Redis or database session/cache store before scaling. Report-response emails use the database queue, so production must run a supervised queue worker and monitor failed jobs. `MAIL_MAILER=log` does not deliver email; configure a real provider, a verified sender, and SMTP/provider credentials through protected environment secrets before enabling real delivery. Apply the reviewed report-response delivery migration separately; do not run all pending migrations while the Together Kosovo schema remains pending approval. Broadcasting is unused.

## Domain, TLS, and edge security

No domain was provided. Substitute the domain actually registered by the owner; do not create DNS records until authorized.

1. Point the root domain's `A` record to the approved application IP. Add `AAAA` only when IPv6 is configured. Optionally point `www` to the root with a `CNAME`, and choose one canonical host with an HTTP redirect.
2. Set `APP_URL` to the canonical `https://` origin.
3. Issue a managed TLS certificate or Let's Encrypt certificate only after DNS points to the host. Enable automatic renewal and monitor expiry.
4. Redirect HTTP to HTTPS at the trusted hosting edge. Set secure session cookies. Enable HSTS only after HTTPS, redirects, subdomains, and certificate renewal have been verified; start with a short `max-age` before considering `includeSubDomains`.
5. Restrict forwarded-proxy trust to the hosting provider's documented proxy addresses. Do not trust arbitrary forwarded headers.
6. Add and test response headers at the edge: `X-Content-Type-Options: nosniff`, an appropriate `Referrer-Policy`, and a restrictive `Permissions-Policy`. Introduce CSP only after accounting for Vite assets, Leaflet, and OpenStreetMap tile origins.

## Server and private-file security

- Serve only Laravel's `public/` directory. Disable directory listing and deny dotfiles, `.env`, source, `vendor/`, `storage/`, and configuration paths.
- Run PHP-FPM as a dedicated unprivileged service account, not root. Keep application code read-only to the web process; grant write access only to `storage/` and `bootstrap/cache/`. Do not use `chmod -R 777`.
- Use SSH keys, disable root/password SSH login after verifying an alternate administrative path, restrict SSH by source where possible, and expose only required web ports. Do not expose MySQL to the public internet.
- Patch the OS and PHP regularly. Use a host firewall and provider-level network rules.
- Keep police and community uploads on private storage and serve them only through the existing authorization-checked routes. Do not run `php artisan storage:link` for private attachments. If a distinct public-media feature is later approved, separate its disk and review each file class before linking it.
- For the largest current police submissions (up to five 10 MB files), align PHP and proxy limits intentionally (for example, `upload_max_filesize=12M`, `post_max_size=64M`, and proxy body limit 64 MB), while retaining Laravel's per-file validation. Verify actual server limits using a test submission.

A minimal Nginx HTTP virtual-host example (replace the hostname and PHP-FPM socket for the chosen host) is:

```nginx
server {
    listen 80;
    server_name example.invalid www.example.invalid;
    root /var/www/police-connect/current/public;
    index index.php;
    autoindex off;
    client_max_body_size 64m;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        try_files $uri =404;
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Terminate TLS at the approved host or add a separately reviewed TLS server block before redirecting HTTP. Confirm the document root is exactly `public/`; this snippet is a starting point, not a substitute for provider-specific proxy, TLS, PHP-FPM, and upload testing.

## Database and safe release process

The configured local database currently reports all 13 project migrations applied. This does not establish production schema state. **Do not run a broad migration on an existing target database until each migration is reviewed, the target environment is confirmed, institutional approval is obtained where needed, and a restorable backup exists.** In particular, do not use `migrate:fresh`, `migrate:refresh`, or unreviewed rollbacks.

The Composer `setup` script installs dependencies, creates `.env` if missing, and builds frontend assets. Separately, `post-create-project-cmd` still runs `key:generate` and `migrate --graceful`; do not invoke generic project creation/bootstrap scripts against an existing database. Initial key creation and production migrations must be deliberate operator steps.

Recommended release sequence:

1. Create a private Git repository and review the exact release diff. No repository or CI workflow exists yet.
2. Provision isolated staging with fictional data, its own credentials, HTTPS, and no production data.
3. In CI, install locked Composer dependencies, run `composer audit`, `composer check-platform-reqs`, tests, Pint, `npm ci`, and `npm run build`. Require manual approval before production.
4. Build an immutable release artifact. On the host, install with `composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader`; deploy the built `public/build` assets. Do not run `npm install` on the serving host unless the deployment design requires it.
5. Confirm the selected host, current release, database endpoint, and backup timestamp. Take a database snapshot and a separate private-upload snapshot; verify a restore procedure before production migrations.
6. Apply reviewed migrations to staging first and run the complete feature suite against MySQL there. Check `php artisan migrate:status`. Inspect and test the Smart Kosovo page and all role/data-isolation paths.
7. After explicit production authorization, apply only the approved migration set with `php artisan migrate --force`. Never run it before the verified backup and migration review. Confirm staging and production migration status independently; this audit did not run migrations.
8. Run `php artisan config:cache`, `php artisan route:cache`, and `php artisan view:cache` for the release. The project's route-cache behavior must be checked on the actual release before enabling route caching.
9. Perform authenticated smoke tests, `/up`, private attachment authorization, language switching, report privacy, email delivery if configured, and the Smart Kosovo public map. Check logs and server metrics.
10. Atomically switch the release symlink (or use the provider's release mechanism). If health checks fail, switch back to the prior code release and restore the database only under the documented recovery procedure; code rollback alone cannot reverse an incompatible schema migration.
11. If workers are added later, run `php artisan queue:restart` during deployment and confirm the worker manager starts them again.

Database migrations are not automatically reversible in a safe operational sense. Use forward corrective migrations where possible. Any database restore requires an agreed recovery point and explicit approval because it can discard writes made after that point.

## Backups, monitoring, and recovery

Configure these services with the hosting provider; none are currently configured:

- Encrypted automated database backups with point-in-time recovery if available; target at least daily snapshots, a 30-day daily retention, and longer weekly/monthly retention based on approved policy.
- Encrypted, versioned backups of `storage/app/private` or the approved private object-storage bucket. Keep backups off-host and in an approved region with access logging and least privilege.
- Back up deployment configuration and secret-manager records securely; do not put `.env` in the same public source repository.
- Test restoration to an isolated environment before launch and periodically thereafter. Record restore duration, integrity checks, and responsible operator. A backup is not verified until restore succeeds.
- Monitor `/up`, HTTP 5xx rate, PHP-FPM and host resources, MySQL availability, disk/object-storage capacity, log volume, backup completion, and certificate expiry. Add queue and scheduler alerts only if those services are enabled.
- Use daily/rotated logs with restricted access and retention. Never log report bodies, attachments, passwords, session IDs, reset tokens, or database secrets. Keep `APP_DEBUG=false`; test that production error pages reveal no stack traces.

## Staging, CI/CD, and institutional gate

Use separate staging and production databases, users, storage buckets, mail credentials, and application keys. Populate staging only with fabricated examples. Since the workspace is not a Git repository and has no CI configuration, no automatic deployment has been configured. A future pipeline should run tests, static/style checks, dependency audits, and the Vite build, deploy staging automatically only after review, and require a human approval gate for production. Keep deployment credentials in the CI secret store and never enable unreviewed automatic production releases.

Treat this as a competition prototype. Before real citizens' or police information is collected, require written institutional authorization, legal and privacy review, approved residency/retention and incident-response plans, independent penetration testing, operational ownership, and sign-off from the responsible authorities. Use fictional demonstration data only until then, and clearly state that this is not an official emergency-response or Kosovo Police service.

## Launch checklist

- [ ] Private source repository and reviewed release commit exist.
- [ ] Staging and production are separate and staging contains fictional data only.
- [ ] Hosting region/provider and data-processing terms are approved.
- [ ] PHP 8.3+, required extensions, MySQL 8+, Composer 2, and compatible Node build environment are verified.
- [ ] `.env` is provisioned out of source control; `APP_ENV=production`, `APP_DEBUG=false`, unique `APP_KEY`, canonical `APP_URL`, and least-privilege DB credentials verified.
- [ ] Database backup exists, restoration has been tested, and migrations were reviewed and explicitly approved.
- [ ] Production migration status is reviewed, approved migrations are applied after a verified backup, and MySQL staging tests pass.
- [ ] Vite assets built; config/view/route cache steps and release rollback tested.
- [ ] Web root is `public/`; OS, SSH, firewall, TLS, redirects, cookies, headers, and private upload access checked.
- [ ] Private files and database have encrypted off-host backups with tested restore.
- [ ] Queue worker/scheduler configured only if required; otherwise documented as unused.
- [ ] Email is tested with the approved delivery provider, or email notifications are not promised.
- [ ] Authentication, role permissions, municipal isolation, anonymous tracking, and private-report access tested on MySQL staging.
- [ ] Smart Kosovo public map is verified not to reveal private records or precise report coordinates.
- [ ] Mobile layouts, all supported locales, error pages, monitoring, alerts, and certificate renewal tested.
- [ ] Legal/privacy, institutional, security, and operational approvals received before any real data or official presentation.
- [ ] Owner has explicitly approved public launch.

## Remaining owner-provided information

Provide the chosen host/provider and region, registered domain, DNS authority, approved production database, mail delivery provider, storage/backup choice, recovery objectives, institutional data-handling approvals, and the person authorized to approve production migrations and launch. Do not send passwords or API keys in chat; enter them directly into the hosting secret manager.
