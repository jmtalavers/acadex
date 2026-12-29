# Acadex

Acadex is a student information system built with Laravel, Inertia, React, and
TypeScript. It includes role-based portals, academic records, class
registration, grade workflows, announcements, and account administration.

## Requirements

- PHP 8.3 or newer, with the extensions required by Laravel and SQLite enabled
- Composer
- Node.js 20.19+ or 22.12+ and npm
- Laravel Herd (optional, for the `acadex.test` local domain)

## Local setup

Run these commands from the project directory in PowerShell. The example
environment uses SQLite, so this setup does not need a separate database
server.

```powershell
composer install

if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
}

New-Item -ItemType File -Path database/database.sqlite -Force | Out-Null
php artisan key:generate
php artisan migrate --seed

npm ci
npm run build
```

The seed command adds local demo accounts and sample academic data. It only
runs in the `local` or `testing` environment. Existing accounts with matching
demo email addresses are left unchanged.

### Open with Laravel Herd

Make sure Herd serves this project at `acadex.test` and that `APP_URL` in
`.env` matches the site URL. The example value is `https://acadex.test`. Open:

```text
https://acadex.test
```

For frontend hot reload, run this in a project terminal:

```powershell
npm run dev
```

Herd serves the Laravel application, so no separate Laravel server command is
needed.

### Run without Herd

Set `APP_URL` in `.env` to `http://127.0.0.1:8000`, then start the Laravel and
Vite development servers in separate terminals:

```powershell
php artisan serve
```

```powershell
npm run dev
```

Open `http://127.0.0.1:8000`.

## Local demo sign-in

After `php artisan migrate --seed`, use one of these accounts:

| Role | Email |
| --- | --- |
| Super Administrator | `superadmin@campusone.test` |
| School Administrator | `schooladmin@campusone.test` |
| Registrar | `registrar@campusone.test` |
| Accounting Staff | `accounting@campusone.test` |
| Department Head | `departmenthead@campusone.test` |
| Faculty | `faculty@campusone.test` |
| Student | `student@campusone.test` |

The development seeder password for these accounts is `CampusOne-Test-2026!`.
Use these accounts only in a local or test database. To create a first
administrator, run this command and follow the prompts:

```powershell
php artisan campusone:bootstrap-admin your-email@example.edu.ph
```

## Database configuration

The `.env.example` file configures SQLite. To use another database, update the
`DB_CONNECTION` and matching `DB_*` values in `.env` before running migrations.
For example, use `pgsql` for PostgreSQL and provide its host, port, database,
username, and password.

## Optional live features

Capybara World uses Laravel Reverb for live presence and player actions. In
Herd, keep the `REVERB_*` and `VITE_REVERB_*` host, port, scheme, and key values
in `.env` aligned with the local site, then start Reverb in another terminal:

```powershell
php artisan reverb:start --host=0.0.0.0 --port=8081 --hostname=acadex.test
```

Keep the Reverb app secret private. Restart `npm run dev` or rebuild the
frontend after changing any `VITE_REVERB_*` values.

## Useful development commands

```powershell
npm run check
npm run types:check
npm run build
php artisan test
npm run test:e2e
```

The end-to-end tests use Playwright and expect the local website to be running.
See [CAMPUSONE.md](CAMPUSONE.md) for the application architecture, workflows,
roles, and additional implementation notes.

## Before deployment

Configure production environment values, a production database, secure
application secrets, HTTPS, and a real mail transport. Do not use the local
demo accounts or seed data in a production environment.
