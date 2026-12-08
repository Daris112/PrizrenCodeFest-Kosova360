<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Deployment readiness

The current verified environment, pending migrations, production requirements, and gated deployment procedure are documented in [DEPLOYMENT.md](./DEPLOYMENT.md). This application is not deployed or approved for operational police use. Do not use the Composer `setup` script as a production deployment command.

## Dockerized database

MySQL is provided by Docker Compose and persists in the `kosova360-mysql-data` named volume. The first start imports the database snapshot from `docker/mysql/init/police_connect.sql`. The MySQL host port is `3307`, so the Laravel `.env` must use:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=police_connect
DB_USERNAME=police_connect
DB_PASSWORD=police_connect
```

Start or rebuild the services:

```powershell
docker compose up -d
docker compose ps
php artisan migrate:status
```

The initialization SQL runs only when the Docker MySQL volume is created. To recreate it from the committed snapshot:

```powershell
docker compose down
docker volume rm kosova360-mysql-data
docker compose up -d mysql
```

To export newer database data for distribution:

```powershell
docker compose exec mysql mysqldump -uroot -proot --single-transaction --routines --triggers --no-tablespaces police_connect > docker/mysql/init/police_connect.sql
```

The SQL snapshot contains application records and potentially personal data. Review it before sharing or committing it to a public repository. For local team laptops, use private repository access or add `docker/mysql/init/police_connect.sql` to `.gitignore` and distribute the snapshot securely instead.

## Police Connect design system

The shared Blade components, responsive navigation, accessibility styles, and semantic color tokens are maintained in `resources/views/components` and `resources/css/app.css`.

Run the app locally and open `/design-system` to preview the component library. This preview route is registered only in the local environment; it is not an application homepage or a public production page.

Use the components in Blade views with tags such as `<x-button>`, `<x-card>`, `<x-status-badge>`, `<x-alert>`, `<x-breadcrumbs>`, and `<x-form.input>`. Buttons require a real `href` for navigation or an appropriate explicit action when used as buttons. The navigation displays future services as unavailable until their routes are implemented.

The public homepage is assembled from reusable sections in `resources/views/components/home`. Sample announcements, impact numbers, and the schematic map are demonstration content only. The map is an illustration, not a live Leaflet/OpenStreetMap data layer. Other unbuilt destinations have named routes and clearly marked preview pages; they do not process reports, accounts, or contact requests. English, Albanian, and Serbian copy is stored in `resources/lang`, with the visitor's language preference kept in the session.

## Police Services

The citizen-facing Police Services module is available at `/police-services`. It includes report submission, private account tracking, verified anonymous status lookup, general safety guidance, and official-resource links. The four-step form accepts up to five private attachments (PDF/JPEG/PNG/WebP, 10 MB each); files are stored on Laravel's private `local` disk and are only downloaded after policy authorization.

Public citizen registration requires selection of an active municipality and stores it as the account's home municipality. This does not determine where a police or community incident occurred. Existing citizen accounts without a municipality can complete that field at `/account/complete` without repeating registration or changing institutional accounts. The registration endpoint always assigns the citizen role; institutional roles remain server-controlled.

The report, attachment, status-history, notification, and user-role tables are created by additive migrations. Apply only migrations that have been reviewed and approved for the target database. The Together Kosovo migration is intentionally still pending, so do not run a general `php artisan migrate` command before that schema is approved. File-backed sessions/cache remain configured so the app does not depend on database session/cache tables.

Citizen accounts can view only their own non-anonymous reports. Anonymous submitters receive a one-time tracking code at confirmation; the code is stored hashed and is required alongside the reference number to view the limited status timeline. Official, non-internal police and community status responses queue one email to the report owner. The message contains no report details and links to the existing authenticated, owner-authorized report page. Anonymous reports have no account email recipient.

Police roles (`police_staff`, `police_admin`, `super_admin`) are not self-selectable during registration. Police staff see only reports assigned to their account; police administrators and super administrators can review all reports. Role grants and report assignments must be made through trusted operator tooling until an audited administration interface is implemented. Internal staff notes are excluded from citizen timelines.

For initial provisioning, a trusted operator can use `php artisan tinker` to set a staff role and assign an existing report:

```php
$staff = App\Models\User::where('email', 'staff@example.test')->firstOrFail();
$staff->forceFill(['role' => 'police_staff'])->save();

$report = App\Models\PoliceReport::where('reference', 'PC-2026-REFERENCE')->firstOrFail();
$report->update(['assigned_to_user_id' => $staff->id]);
```

Never accept or mass-assign `role` or `assigned_to_user_id` from public requests.

This platform is not an emergency response service. Reports do not guarantee investigation, monitoring, a response time, or any particular outcome. Public safety text is general educational content, not an official police announcement.

## My Community

The municipal reporting service is available at `/my-community`. It uses the shared `police_reports`, attachments, and update-history tables with a `report_type=community` discriminator; police queues and policies continue to exclude community reports. Community reports require an authenticated citizen account and remain private by default. Up to five JPG/PNG/WebP photos (5 MB each) are stored on the private `local` disk. Exact map coordinates are visible only to the report owner and authorized staff. A municipal administrator must approve a separately written public title, summary, and approximate location before an issue appears in the public directory or statistics.

The `municipalities` table is shared by the application and uses a stable code, a unique URL slug, Albanian/Serbian/English display names, an optional description, and an active flag. Municipality IDs are used by existing foreign keys; do not replace or infer them from a resident's home municipality. Community reports store the municipality where the issue occurred.

After applying reviewed migrations, seed just the 38 municipality records with:

```bash
php artisan db:seed --class=MunicipalitySeeder
```

To seed municipalities and the community categories together, use:

```bash
php artisan db:seed --class=CommunityReferenceSeeder
```

Both reference seeders are safe to repeat: they insert missing municipality codes/category slugs and preserve existing rows. They do not create citizens, reports, announcements, or sample statistics. Localities, departments, and category-routing rules can be maintained by a provisioned municipal administrator at `/municipal/admin/community/reference-data`. Municipal staff can review reports and draft announcements for their assigned municipality; municipal administrators can publish announcements and approve public issue summaries. Super administrators can manage all municipalities.

The report form uses Leaflet with OpenStreetMap tiles and attribution. Public issue pages never expose the submitted photos, internal notes, or exact coordinates. Do not encourage citizens to undertake repairs that require professional expertise or authorization.

## Together Kosovo

Together Kosovo provides approved volunteer activities and campaigns, participant registration, organizer-managed attendance verification, volunteer profiles, verified-hours achievements and certificates, and municipal community-project proposals with supporter counts and public progress updates.

The Together Kosovo migration is intentionally held pending approval before it is applied to the live database. Do not run a general `php artisan migrate` until that migration is approved, because it would apply the pending Together Kosovo schema as well. Seed only the static achievement reference records after its schema is installed, using `php artisan db:seed --class=TogetherAchievementSeeder`.

Activities and campaigns remain private to organizers until an authorized municipal administrator (or super administrator) approves them. Only authenticated participants can register, registrations are capacity-checked under a database transaction, and cancellation is restricted to the registering participant. Authorized organizers verify attendance after an activity ends; audit records preserve each verification and volunteer hours are derived only from verified attendance. Certificates are issued after verified participation and are visible only to their owner or a super administrator.

Community proposals are kept distinct from approved projects. Public support is not municipal approval, funding, a permit, or a commitment to implement a proposal. Municipal administrators can review proposals only for their assigned municipality, and cannot approve their own proposals. Internal review notes and non-public project updates remain private. Any public progress entry must not be interpreted as permission to perform work requiring qualified professionals or official authorization.

Volunteer activities must identify safety requirements and cannot be used to recruit citizens for electrical, structural, hazardous-road, or other work requiring qualified professionals or authorization. Where a minimum age is set, participants self-attest to meeting it; the application does not collect dates of birth. Organizers remain responsible for appropriate adult supervision.

## Search and notifications

The global search is available at `/search`; it searches public content and only the reports the signed-in user is authorized to access. Report queues and public directories support query-string filters and pagination. The notification center is available at `/notifications`, with owner-scoped read actions and category preferences.

Unread counts and search suggestions use rate-limited JSON endpoints. Notification counts refresh by periodic polling; broadcasting is not configured. Official report-response emails use a database queue job with three attempts and progressive retry delays. The notification preference is enabled by default and can be changed in the existing notification preferences page. Delivery status and attempt count are recorded per official report update. A `log`, `array`, `null`, or failover mailer is treated as unavailable; in this case no email is queued and the delivery is recorded as failed.

To enable report-response email, configure a real Laravel mailer in the server's `.env` file. For SMTP, set `MAIL_MAILER=smtp`, `MAIL_SCHEME=smtp` (or the scheme required by your provider), `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, and `MAIL_FROM_NAME`. Use the provider's verified sender address. Store credentials only in the protected environment or secret manager; never commit them or print them in logs. The example environment intentionally keeps `MAIL_MAILER=log` and contains no real credentials.

On any target database where this migration has not yet been applied, apply it separately (do not run every pending migration):

```powershell
php artisan migrate --path=database/migrations/2026_11_14_130153_create_report_response_email_deliveries_table.php
```

The database queue also requires the existing `jobs` and `failed_jobs` tables. Keep a supervised worker running with `php artisan queue:work database --tries=3`; monitor failed jobs with `php artisan queue:failed` and retry only after correcting the delivery issue. Restart workers after configuration changes. Laravel considers a message sent when the configured mail transport accepts it; verify provider delivery separately before treating email as operational.

The additive notification-preferences migration is `database/migrations/2026_11_08_000008_add_notification_preferences_to_users_table.php`. Apply only that migration when ready, rather than running all pending migrations, with:

```powershell
php artisan migrate --path=database/migrations/2026_11_08_000008_add_notification_preferences_to_users_table.php
```

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
