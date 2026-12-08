# POLICE CONNECT – Kosovo integration report

**Review status:** ready for internal testing; not ready for competition launch or operational use.

This review inspected the Laravel routes, controllers, policies, requests, models, migrations, Blade views, JavaScript integration points, translations, notification flow, storage configuration, and existing tests. Tests ran with the SQLite `:memory:` database configured in `phpunit.xml`; they did not use or alter the local MySQL database.

## Application inventory

| System | Implemented and checked | Gaps and limits |
| --- | --- | --- |
| Police Services | Public information and report form, authenticated and anonymous submissions, private attachments, tracking reference and secret, authenticated ownership checks, assigned staff queues, report status changes, internal notes, in-app notifications, throttling, and English/Albanian/Serbian pages. | No password recovery or email verification. Email notifications are not implemented; the current mailer is `log`. Staff actions and municipality/police separation still need a MySQL staging security review. |
| My Community | Authenticated issue submission, municipality/locality/category validation, private photos, scoped municipal report queues, department routing, status updates, public summaries, announcements, and municipality-scoped reference-data screens. | Public map and public report content need manual privacy review with representative fabricated records. Municipal role boundaries have feature coverage but no independent security review. |
| Together Kosovo | Published activity and campaign discovery, registration capacity and cancellation, opt-in volunteer profiles, organizer approval, attendance verification/audit records, verified hours, certificates, project proposal review, progress updates, and in-app notifications. | Certificates are prototype participation records, not professional qualifications. There is no general user/profile/password administration. Rejected proposal detail URLs had an access-control gap; this review fixed it and added regression coverage. |
| Smart Kosovo | Leaflet/OpenStreetMap client integration, JSON map data, municipality/category/search filters, and public announcement, community issue, project, and activity data. Approval/public visibility filters and omission of raw coordinates were verified by feature tests. | The map endpoint returns a combined result set without pagination; large datasets may produce slow responses or large payloads. No load test was run. OpenStreetMap tiles require a visitor's browser to contact that third party. |
| Shared reporting and notifications | Police and community reports share `police_reports` with a `report_type`; report updates and attachments reference the shared record. Feature tests check report-type separation, private attachment access, internal-note visibility, notification ownership/preferences, search authorization, and municipal isolation. | Tests do not establish production database behavior, migration safety, concurrency under load, or complete access-control coverage for every role and action. |
| Authentication and administration | Registration, login, logout, session regeneration/invalidation, throttling, default citizen role assignment, and module-specific staff/organizer authorization are implemented. Role checks occur server-side in policies, Form Requests, and controller guards. | Password recovery, email verification, general account profile editing/password changes, role-management UI, a unified administrative dashboard, and centralized audit logs are not implemented. Module screens do not constitute a full system administration console. |
| Localization and frontend | Translation files exist for English, Albanian, and Serbian; language selection persists; Vite builds the assets successfully. | The tests cover selected pages and language paths, not every string, form error, notification, or responsive breakpoint. No browser-driven visual, keyboard, or screen-reader review was performed. |

There is no separate `routes/api.php`; the Smart Kosovo JSON endpoint and search suggestions are web routes. The codebase has no scheduled application tasks or `ShouldQueue` jobs. Notifications currently use Laravel's database channel synchronously; no production queue worker or scheduler is needed for the inspected flows. Broadcasting is unused.

## Security correction

`showProject` allowed rejected proposals to render at their public detail URL even though the project directory excluded them. The page exposed proposal details to anyone who knew the slug. The controller and `CommunityProjectProposalPolicy::view` now restrict rejected proposals to their proposer and an authorized municipal reviewer or super administrator. Submitted and under-review proposals remain viewable as intended by the existing review-state page. A regression test covers guest, unrelated citizen, proposer, and same-municipality reviewer access.

Files changed:

- `app/Http/Controllers/TogetherKosovoController.php`
- `app/Policies/CommunityProjectProposalPolicy.php`
- `tests/Feature/SearchNotificationsTest.php`

## Test results

- `php artisan test`: **52 tests passed, 360 assertions, 0 failures, 0 skipped**. This run used the isolated in-memory SQLite database from `phpunit.xml`.
- Focused rejected-proposal authorization test: **1 test passed, 10 assertions**.
- `npm.cmd run build`: **passed** with Vite 8.
- `vendor/bin/pint --test` for the three changed PHP files: **passed**.
- Repository-wide `vendor/bin/pint --test`: **failed** on line-ending differences in 23 PHP files. No mass formatting change was made; this workspace has no Git metadata to establish which files predate this review.

These are automated feature/build/style results, not a full browser-based end-to-end, MySQL integration, penetration, privacy, or performance certification.

## Remaining issues and manual verification

### High priority before competition demonstration

- Decide whether public registration remains enabled and provision privileged accounts through a controlled process. Registration currently creates a citizen account only; it does not provide a safe role administration workflow.
- Review every role/action pair using fabricated accounts, including police staff/admin versus municipal staff/admin and super administrator. Test all direct URLs and file downloads against a MySQL staging database.
- Confirm that public map summaries, locations, proposal content, and all published records are safe to disclose. Use only fabricated demonstration data until approved.
- Complete a browser-based review at the requested mobile/tablet/desktop sizes and keyboard-accessibility checks. Verify Leaflet tile loading, filters, forms, menus, and all visible controls.
- Provide a demonstration disclaimer. This is a competition prototype, not an official Kosovo Police or emergency-response service.

### Additional incomplete work

- Implement password reset, email verification, account profile/password management, a complete administrative dashboard, role management, and audit logging if these are required by the competition scope.
- Run MySQL integration tests on a dedicated staging DB, inspect all migrations, and verify a restorable backup before applying schema changes outside the test database.
- Add pagination or bounded/filterable results to the Smart Kosovo data endpoint; then measure response size and database query performance under realistic fabricated data.
- Configure and test real email delivery only if email notifications are part of the approved scope. Review retention, logging, private storage, backup, and monitoring policies before any sensitive-data use.
- Run a dependency audit, full role-based security assessment, privacy/legal review, and independent penetration test before any operational deployment.

## Final assessment

**Ready for internal testing.** The automated suite and production frontend build pass, and the rejected-project disclosure issue is corrected. The application is not ready for a competition demonstration until the manual role/privacy/UI checks and missing operational requirements are resolved. It is not production-ready; production use requires institutional authorization, legal and privacy approval, approved data handling, and independent security review.
