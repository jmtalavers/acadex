# Acadex - Student Portal Capstone Implementation

Acadex is a working student information system foundation in the existing Laravel project. It now supports account and role administration, academic setup, student class registration, faculty rosters and grade entry, and Registrar-controlled grade publication. This is suitable as a capstone implementation and demo, with the operational limits documented below.

## Local email verification bypass

Local testing currently uses `LOCAL_SKIP_EMAIL_VERIFICATION=true` in `.env`.
When `APP_ENV=local`, signed-in users can access their authorized portal and
settings without verifying email. Administrator actions use the same rule;
verification prompts and notification emails are suppressed. Existing
`email_verified_at` values are not changed. Login, active-account checks, role
permissions, password confirmation, and configured MFA remain enforced.

To require email verification again locally, set
`LOCAL_SKIP_EMAIL_VERIFICATION=false` and run `php artisan config:clear`.
The flag is ignored outside the local environment, including production.
The environment example defaults to verification enabled (bypass false).

The current `.env` selects PostgreSQL `acadex`. The email verification bypass
does not alter stored verification timestamps.

## Environment and compatibility

| Component          | Verified configuration                                   |
| ------------------ | -------------------------------------------------------- |
| Local site         | http://acadex.test, served by existing Laravel Herd      |
| PHP                | Herd PHP 8.3.33                                          |
| Laravel            | 13.35.0                                                  |
| Inertia            | PHP adapter 3.5.1; React adapter 3.8.0                   |
| React / TypeScript | React 19.3.0; existing TypeScript configuration retained |
| Styling            | Tailwind 4.3.3, existing shadcn/ui and Lucide components |
| Frontend tooling   | Existing Vite 8 / Vite Plus 0.3.0 configuration          |
| Access control     | Spatie Laravel Permission 8.3.0                          |
| Browser testing    | Playwright, Chromium desktop and mobile emulation        |
| Database           | Local PostgreSQL database `acadex`                       |
| Time               | Server timestamps UTC; audit display Asia/Manila         |

The domain was identified from Herd's parked directory, `.test` configuration, and DNS. No additional Laravel project or PHP server was created. APP_NAME and APP_URL were configured in the first implementation; the previously missing application key was generated once. Secrets are not documented here.

Spatie supports Laravel 13 on PHP 8.3: https://spatie.be/docs/laravel-permission/v8/prerequisites. Its normal permission tables and HasRoles trait are used; no competing custom role store remains. The current local database is PostgreSQL `acadex`; later phases must validate PostgreSQL locking and operational behavior.

## Architecture

The application is an Inertia modular monolith. Fortify handles authentication, password resets, email verification, MFA, and passkeys. Laravel `can` middleware and a user-access policy enforce permissions on the server. Form Requests validate administrative changes. Transactional Actions enforce access invariants, revoke sessions, and record audit events. React renders typed Inertia data and submits to Laravel; permission checks in navigation are presentation only.

The role enum is the canonical set of seven role names. Spatie stores role memberships and permissions in `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, and `role_has_permissions`. Accounts may hold multiple roles. New and pre-existing accounts receive only Student access by default. Migration defaults never promote an account to an administrator; only the guarded local development seeder and explicit first-administrator command create administrator access.

## Working Phase 1 functionality

- Existing login, logout, password reset, verified-email access, rate limiting, and MFA retained.
- Inactive accounts cannot log in or continue an existing session; activation is checked again after MFA/passkey login completion.
- `/dashboard` selects the first assigned role in the documented role order below. Multi-role accounts can switch using the sidebar.
- Public registration is closed by default, including direct GET and POST requests. A School or Super Administrator can enable it under School settings. Public submissions cannot choose roles, verification status, or activation status.
- Administrators can search and paginate accounts, replace role assignments, activate/deactivate accounts, and inspect the permission reference.
- School Administrators can manage ordinary roles but cannot grant administrator roles or modify administrator accounts. Super Administrators can manage other administrators. Neither can change their own access through this interface.
- Access and registration changes require recent password confirmation, a reason, validation, and an optimistic version check. The server rechecks the actor inside the transaction. Role locks serialize administrative access mutations; a last-active-Super-Administrator safeguard is included.
- Access changes revoke database sessions and remember tokens. Staff self-deletion is blocked. Existing academic identity retention is preserved.
- Read-only, paginated audit history records before/after values, actor IDs, subjects, reasons, and UTC timestamps. This is application audit history, not an externally tamper-proof compliance archive.
- Responsive role dashboards use real account counts where authorized and real published announcements. Other workflow cards are explicitly labeled not yet implemented.
- Shared design uses Inter, #1D4ED8 primary, #F8FAFC light background, and #0F172A dark background. Shared components include page headers, stat cards, tables, status badges, empty/loading states, search/filter controls, confirmation dialogs, term selector, notification and profile dropdowns, and dashboard layout.
- Accessible error pages cover forbidden, missing, expired-session, throttled, and production server errors. Local debugging remains enabled as it was in the existing configuration.

MFA is supported and tested for privileged accounts; institution-wide mandatory MFA enrollment is not imposed yet. The security card shows the actual enrollment state. Passkeys need a secure browser origin; the current HTTP Herd domain has not been converted to HTTPS by this change.

## Role routes and Phase 1 permissions

| Role                 | Default portal | Working access                                                                        |
| -------------------- | -------------- | ------------------------------------------------------------------------------------- |
| Super Administrator  | `/admin`       | Dashboard, user access including other administrators, school settings, audit history |
| School Administrator | `/admin`       | Dashboard, ordinary user access, school settings, audit history                       |
| Registrar            | `/registrar`   | Role dashboard and published campus notices                                           |
| Accounting Staff     | `/accounting`  | Role dashboard and published campus notices                                           |
| Department Head      | `/department`  | Role dashboard and published campus notices                                           |
| Faculty              | `/faculty`     | Dashboard, assigned class rosters, and grade entry                                    |
| Student              | `/student`     | Own profile, classes, self-service registration/drop, released grades, announcements  |

Default portal priority follows this table. Dashboard access does not imply access to another role's records. Super Administrators do not automatically bypass every data policy. Give an account additional roles when access is explicitly required.

The role-permission reference is read-only in Phase 1. Arbitrary editing of permission definitions and granular academic/financial permissions belong with their later workflows.

## First administrator and local use

`php artisan db:seed` creates one local development account for each of the seven roles. The seeder only runs in `local` or `testing`, verifies the seeded email addresses for convenient local sign-in, and skips matching emails without changing existing accounts. Each account uses the shared development-only password `CampusOne-Test-2026!`; change or remove these accounts before using a shared environment. The academic fixture seeder also links sample academic records to the local student account.

From this directory, using Herd's existing PHP:

```powershell
php artisan campusone:bootstrap-admin your-institutional-email@example.edu.ph
```

For an institution-specific administrator, enter the person's name and a strong password in the interactive prompts. Password entry is hidden. The command requires an unused email address, creates only the first Super Administrator, and records a console bootstrap audit event. It does not open registration. It refuses further use once a Super Administrator exists.

For local testing, the seeder provides these accounts:

| Role                 | Email                           |
| -------------------- | ------------------------------- |
| Super Administrator  | `superadmin@campusone.test`     |
| School Administrator | `schooladmin@campusone.test`    |
| Registrar            | `registrar@campusone.test`      |
| Accounting Staff     | `accounting@campusone.test`     |
| Department Head      | `departmenthead@campusone.test` |
| Faculty              | `faculty@campusone.test`        |
| Student              | `student@campusone.test`        |

All use the shared development password `CampusOne-Test-2026!`. Run `php artisan db:seed` to add any missing accounts. Matching existing email addresses are skipped unchanged.

1. Open http://acadex.test/login and sign in with a local role account.
2. The configured local verification bypass permits testing without inbox access. It is ignored outside the local environment.
3. Configure MFA under Account settings / Security if you want to exercise the privileged-account flow.
4. Use User management, School settings, and Academic setup for access and academic records. When password confirmation is requested, return to the form and resubmit after confirming; unsafe requests are not automatically replayed.

Users added through enabled registration begin as Students. A linked registrar-maintained student record is still required to show academic data. Staff invitations/bulk provisioning are not implemented in Phase 1.

Herd serves the built frontend directly. Use `npm run dev` for frontend hot reload. No alternate PHP development server is needed.

### Capybara World live connection

Capybara World uses Laravel Reverb for live presence and player actions. In local Herd, keep the Reverb settings in `.env` aligned with the app and browser: `BROADCAST_CONNECTION=reverb`, matching `REVERB_APP_ID`, `REVERB_APP_KEY`, and `REVERB_APP_SECRET`, and `REVERB_HOST=acadex.test`, `REVERB_PORT=8081`, `REVERB_SCHEME=https`. Set `REVERB_SERVER_HOST=0.0.0.0` and `REVERB_SERVER_PORT=8081`; the `VITE_REVERB_*` values should point to the same host, port, scheme, and app key. Keep the app secret private.

Herd does not start the WebSocket server automatically. From a second terminal in the project directory, run this command and leave it running:

```powershell
php artisan reverb:start --host=0.0.0.0 --port=8081 --hostname=acadex.test
```

The secure site connects to `wss://acadex.test:8081`; passing the Herd hostname lets Reverb use Herd's site certificate. If you change `VITE_REVERB_*`, restart `npm run dev` or rebuild the frontend with `npm run build` so Vite picks up the new values. Presence authorization also requires a signed-in active student with an active student record and capybara pet. No queue worker or Redis service is needed for these immediate broadcasts. See the [Laravel Reverb SSL and startup docs](https://laravel.com/docs/13.x/reverb#ssl).

## Database changes and integrity

Two Phase 1 migrations create Spatie's tables and add `users.is_active`, `users.access_version`, `school_settings`, and `audit_logs`. Four Phase 2 migrations add the academic foundation. Follow-on additive migrations support class registration, grade workflow, and subject discussions. `subjects` was renamed to `courses`, and the existing course-offering foreign key column was renamed to `course_id`; existing course, offering, enrollment, term, program, and student identifiers and records remain in place. New year links were backfilled from existing term dates. New curricula, colleges, departments, prerequisite maps, course maps, faculty, subject announcements, and comments were added. The current local database is PostgreSQL `acadex`; migrations and local seeders ran successfully.

The existing per-offering `enrollments` structure remains in place. Phase 2 has not introduced enrollment-header tables or replaced historical enrollment records.

Application tests use isolated in-memory SQLite; the additive migrations were also applied to local PostgreSQL. PostgreSQL enrollment-capacity concurrency is not implemented in this phase.

## Files created or modified in Phase 1

| Area               | Files                                                                                                                                                                                                           |
| ------------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Role domain        | `app/Enums/Role.php`, `app/Models/User.php`, `app/Policies/UserAccessPolicy.php`                                                                                                                                |
| Settings and audit | `app/Models/SchoolSetting.php`, `app/Models/AuditLog.php`                                                                                                                                                       |
| Access actions     | `app/Actions/Access/UpdateUserAccess.php`, `UpdateSchoolSetting.php`                                                                                                                                            |
| HTTP               | `app/Http/Controllers/Admin/{UserAccess,SchoolSetting,AuditLog}Controller.php`, `DashboardController.php`, `WorkspaceController.php`, existing StudentPortal and Settings/Profile controllers                   |
| Validation         | `app/Http/Requests/Admin/UpdateUserAccessRequest.php`, `UpdateSchoolSettingRequest.php`                                                                                                                         |
| Authentication     | `app/Http/Middleware/EnforceAccountAccess.php`, `HandleInertiaRequests.php`, `app/Actions/Fortify/CreateNewUser.php`, `app/Providers/FortifyServiceProvider.php`, `AppServiceProvider.php`, `bootstrap/app.php` |
| Provisioning       | `app/Console/Commands/BootstrapAdministrator.php`, `database/seeders/DatabaseSeeder.php`                                                                                                                        |
| Database           | `database/migrations/2026_10_09_000001_create_permission_tables.php`, `2026_10_09_000002_add_access_controls.php`, `config/permission.php`                                                                      |
| Routing            | `routes/web.php`                                                                                                                                                                                                |
| Components         | `resources/js/components/campus.tsx`, `profile-dropdown.tsx`, existing app-sidebar, app-sidebar-header, nav-main, input-error                                                                                   |
| Layout and theme   | `resources/js/layouts/dashboard-layout.tsx`, existing sidebar/auth layouts, `resources/css/app.css`, `resources/views/app.blade.php`, `vite.config.ts`                                                          |
| Pages              | `resources/js/pages/workspace.tsx`, `admin/{users,settings,audit}.tsx`, `errors/status.tsx`; existing welcome, dashboard, auth/login                                                                            |
| Frontend contracts | `resources/js/types/auth.ts`, `global.d.ts`, `resources/js/app.tsx`                                                                                                                                             |
| Testing            | `tests/Feature/AccessControlTest.php`, existing registration/dashboard/student tests, `tests/TestCase.php`, `phpunit.xml`, `playwright.config.ts`, `tests/e2e/foundation.spec.ts`                               |
| Dependencies/docs  | `composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `.gitignore`, `CAMPUSONE.md`                                                                                                             |

The directory has no Git repository, so no commit or diff history was available. Generated Wayfinder files and built assets are ignored by the existing project configuration.

## Commands and verification

Verified results for this phase: 80 backend tests and 14 desktop/mobile Playwright tests pass. TypeScript, lint/format checks, the production build, Pint, and PHPStan pass. Browser scenarios log in as Registrar and Student demo accounts, browse academic setup, view sample classes, open class registration, and view subject discussions.

Installation/configuration commands executed included `composer require spatie/laravel-permission:8.3`, the Spatie vendor-publish command, `php artisan migrate --no-interaction`, `npm install --save-dev @playwright/test`, and `npx playwright install chromium`. The package's published migration was named to run before the access-default migration. The existing Composer post-update feature installer also ran with its existing authentication selections.

Validation commands:

```powershell
npm run check
npm run types:check
npm run build
php artisan test
php vendor/bin/pint --test
php vendor/bin/phpstan analyse --no-progress --memory-limit=512M
npm run test:e2e
```

The backend suite verifies authentication, seven-role isolation, multi-role access, privilege escalation prevention, activation, registration controls, stale writes, password confirmation, privileged MFA, deactivation during pending MFA, audited mutations, bootstrap behavior, academic data integrity, enrollment capacity, duplicate-course and schedule checks, faculty grade access, and published-grade privacy. The test environment has a fixed test-only encryption key and disables Vite rendering so PHP tests do not depend on generated assets.

Playwright uses the real Herd site, with no separate server. Browser tests cover public landing/login pages, unauthenticated portal redirects, invalid credentials, closed registration, responsive overflow checks, the bright default theme, authenticated Registrar academic setup, and the Student portal on desktop and mobile. They do not create accounts or alter school settings. If registration has intentionally been enabled, the closed-registration browser test skips rather than changing that setting.

For a clean frontend install use `npm ci`. The pre-existing Vite Plus version is retained, with the patched `tinypool` override from the first implementation. Build artifacts must exist before browser tests. Set `CAMPUSONE_TEST_URL` only if your Herd site changes.

## Phase 2 academic foundation

The Registrar and authorized administrators can manage academic years and terms, colleges, departments, programs, courses, prerequisite/co-requisite rules, curricula, curriculum-course placement, student records, and faculty records from **Academic setup**. The screens use server-side validation, search, status filters, pagination, authorization policies, protected reference checks, and audit events. Only one term can be marked current. Published curricula already used by students cannot be edited in place; create a new version.

The student portal uses the linked student, program, curriculum, current-term, course, enrollment, instructor, and released-grade data. Students can register in open sections during the registration window; the server checks account and term status, existing registration, section capacity, published prerequisites, co-requisites, and schedule conflicts. Students can drop a class before registration closes. Faculty can update grades only for sections assigned to their account. Grade edits remain hidden from students until a Registrar publishes them. These changes are audited.

On **My subjects**, students see enrolled subjects as clickable cards. Each class page shows published announcements, lessons, and activities from its assigned teacher, optional links to learning materials, a comment thread, and Like/Love/Celebrate reactions. Posts appear in the portal as soon as the teacher publishes them, so students can access them asynchronously. Only enrolled students can read, comment, or react; students can delete their own comments. Only the faculty member assigned to a section can post to the class. Faculty can review their posts, student conversations, and reaction totals in the class roster. Class discussions, posts, and reactions are audited. In-app notifications alert enrolled students to new class posts and assigned faculty to new comments or reactions; notifications link back to the relevant class and update in the portal header.

The local seeders provide Philippine college examples, a BSIT curriculum, student and faculty records, enrolled classes, an open section for registration, and a sample teacher announcement with a student comment. The first-semester demo registration window runs through October 31, 2026. Seeders only run in `local` and `testing`, use first-or-create behavior, and do not reset matching accounts or academic records.

Run `php artisan migrate` and `php artisan db:seed` from the project directory. Open http://acadex.test, sign in as `registrar@campusone.test` to manage academic data, or `student@campusone.test` to view the student portal. Both use `CampusOne-Test-2026!` only when those local accounts were created by the development seeder. Existing matching user accounts are intentionally left unchanged by reruns.

## Remaining work and limits

- Financial assessments, payment recording and reconciliation, and cashier workflows are not yet implemented. No payment gateway is configured.
- Student document requests, registrar document issuance, and support tickets are not yet implemented.
- Configurable grading policies, automated GWA computation, transcript generation, and grade correction approval workflows are future capstone extensions.
- Department-level curriculum approval, faculty attendance, LMS content and submissions, and advanced analytics are not yet implemented.
- Production deployment, HTTPS and production mail, backups and restoration, query/load validation, institutional privacy/retention procedures, and launch/security review remain necessary before real institutional use.

Recharts, advanced TanStack tables, and React Hook Form/Zod are deferred until the modules need them. Phase 1 forms use Inertia with authoritative Laravel validation. Queue infrastructure from the starter is retained; asynchronous business jobs arrive with their modules. Subject notifications use Laravel's database notification channel.

This is a verified project foundation, not a claim that the complete SIS is ready for institutional launch.
