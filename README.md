# OSCA SeniorCare

A web system for the **Office of Senior Citizens Affairs (OSCA) of Bansud, Oriental Mindoro**. It keeps the senior citizen records of the municipality and runs the office's day-to-day work online: registration and OSCA IDs, service applications, the Social Pension payout, health monitoring, and reports.

Senior citizens use a mobile-friendly portal (also installable as an Android app). The office staff, barangays and the Federation each have their own admin portal.

## Contents

- [Who uses it](#who-uses-it)
- [Main features](#main-features)
- [Policies built into the system](#policies-built-into-the-system)
- [Tech stack](#tech-stack)
- [Run it locally](#run-it-locally)
- [Tests](#tests)
- [Deploy to Hostinger](#deploy-to-hostinger)
- [Scheduled jobs](#scheduled-jobs)
- [Backup and restore](#backup-and-restore)
- [Production checklist](#production-checklist)
- [Project documents](#project-documents)
- [Code layout](#code-layout)

## Who uses it

| Role | Main work |
|---|---|
| **Senior citizen** | Registers or claims an existing OSCA record, applies for services, sees pension payouts, digital OSCA ID, documents, messages. |
| **OSCA Head** (`head_admin`) | Issues OSCA IDs, sets up services, uploads the LGU Social Pension masterlist and schedules payouts, decides incentives, monitors health, reports. |
| **Encoder** | Keeps records complete: encodes and imports seniors, checks data, carries out archive and restore decisions, approves contact changes. |
| **Barangay Admin** | Interviews and approves registrations of its own barangay, verifies OSCA ID cards, runs the payout day, yearly validation, health follow-up. |
| **Federation President** | Moves service applications to the right office, coordinates the barangays, sends broadcasts. |
| **System Admin** | Accounts, settings (email, SMS, messages, security), backups, system health, help desk. |

Each role sees only its own menu. A Barangay Admin sees only the seniors of its own barangay. The full list of duties and every process step by step is in [docs/SeniorCare-Roles-and-Processes.docx](docs/SeniorCare-Roles-and-Processes.docx).

## Main features

- **Registration:** new member, transfer, or claim of an existing OSCA record (OSCA ID + birthday). ID and selfie check, duplicate check, contact verification by code (OTP). An OSCA ID card that is not in the imported list waits for Barangay verification.
- **OSCA ID:** ID number generation, ready-for-pickup and collection tracking, digital ID with Date Issued.
- **Service applications:** requirements from saved documents, routing to the responsible office, tracking number, overdue reminders, DSS priority order.
- **Social Pension:** upload of the official LGU masterlist (Excel/CSV), matching to OSCA records, payout scheduling, payout-day claiming (including representatives), no-show follow-up, reports. Deceased or archived seniors on the list are flagged, get no payout, and can be printed as a **Report to LGU**.
- **Health:** health profile, quarterly health check, flagged seniors for barangay follow-up, referrals.
- **Records upkeep:** archive and restore requests, yearly validation, contact-change approvals, masterlist export with a data check.
- **Communication:** in-app notifications, email, SMS (IPROG), web push, messages, announcements and events, help desk, an assistant for common questions.
- **Reports:** monthly, barangay, services, allowances, claimed vs unclaimed, health, incentives, DSS reports, and a **Performance Report** (processing times, reach per barangay, pension claim rates).
- **Security:** role middleware, admin PIN and idle lock, login lockout and unlock requests, private storage for personal files, document access log, audit log of important changes.

## Policies built into the system

- **The DSWD decides who becomes a social pensioner.** Only seniors who meet the four conditions can apply; the system ranks them for the slots and the OSCA Head submits the list. For the payout, the system matches the official masterlist to OSCA records and reports problems back.
- **The Barangay gives every payout** (incentives, pension, other aid) and records claims and no-shows.
- **The DSS is for prioritizing assistance only.** Verified Indigenous People (IP) seniors come first.
- **Nothing is deleted.** Records are archived; superseded masterlists are kept as the official record.
- **Important changes are logged** with who did it and when (Monitoring & Audit).

## Tech stack

- PHP 8.2, Laravel 12, MySQL / MariaDB
- Blade views with Bootstrap 5; Vite and Tailwind for built assets
- `barryvdh/laravel-dompdf` for PDFs; Excel (XLSX) and CSV import through the app's own reader (needs the PHP `zip` and `simplexml` extensions)
- PHPUnit tests on in-memory SQLite
- Hosted on Hostinger shared hosting; Android app as a Trusted Web Activity (TWA)

## Run it locally

Requirements: PHP 8.2+, Composer, Node.js, and MySQL or MariaDB (XAMPP works).

```bash
git clone <repository-url> osca
cd osca
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Edit `.env`: set `DB_CONNECTION=mysql` and the `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` of your local database (the XAMPP setup used during development runs MariaDB on port 3307). Then:

```bash
php artisan migrate
php artisan db:seed            # barangays, sitios and default system settings
php artisan storage:link
npm run build                  # or: npm run dev
php artisan serve
```

Open `http://127.0.0.1:8000`. Seniors sign in at `/senior/login`, office accounts at `/admin/login`.

Email and SMS are set up by the System Admin in **System Settings → Email (SMTP)** and **SMS (IPROG)**; with `MAIL_MAILER=log` local emails go to `storage/logs/laravel.log`.

## Tests

```bash
php artisan test
```

Tests run on an in-memory SQLite database (see `phpunit.xml`), so they never touch your local data. Each test file creates only the tables it needs. At the time of writing the suite has 514 tests.

Run one area with a filter, for example `php artisan test --filter SocialPensionRosterWorkflowTest`.

## Deploy to Hostinger

The app lives in `~/osca` on the server and is updated with `git pull` over SSH. Hostinger disables `proc_open`, so Composer scripts cannot run there:

- Run `composer install` on the server only when `composer.json` changed. When it runs, the `package:discover` error about `proc_open` is expected and harmless.
- PDF, backups and scheduled jobs are written to work without `proc_open` (for example, database backups fall back to a PHP dump).

Routine update:

```bash
cd ~/osca
git pull
php artisan migrate --force        # only when there is a new migration
php artisan optimize:clear
php artisan config:cache
php artisan view:cache
```

`deploy.sh` runs the full sequence (including Composer and route cache) for bigger updates.

Then run `php artisan osca:live-check` and follow [docs/LIVE_CHECKLIST.md](docs/LIVE_CHECKLIST.md).

## Scheduled jobs

One cron entry on the server runs Laravel's scheduler every minute:

```
* * * * * cd ~/osca && php artisan schedule:run >> /dev/null 2>&1
```

The jobs (see `routes/console.php`) run inside that process, because the host cannot start separate processes:

| When | Job |
|---|---|
| Every minute | Heartbeat (shows the cron runs, in System Health and `osca:live-check`) |
| Every minute | Sends queued emails (`queue:work --stop-when-empty`) |
| Hourly | Flags overdue service applications |
| 00:00 | Archives events and announcements past their date |
| 01:00 | Daily automation: database backup, weekly files backup, monthly report notice, incentive list, ID expiry reminders, validation reminders |
| 06:00 | Federation broadcast reminders |
| 08:00 | Payout reminders for the next day |

If the cron is missing, the daily automation still runs on the first admin page load of the day, but queued emails will wait.

## Backup and restore

Backups are in **System Settings → Backup** (System Admin) and in `storage/app/private/system-backups` (never in the public folder):

- **Database** (`osca-db-…sql`): daily, keeps the newest 14 by default.
- **Files** (`osca-files-…zip`): weekly ZIP of every upload (IDs, documents, photos, referral files, forms); keeps the newest 3.

Both stay on the same server, so the System Admin downloads the newest of each at least weekly and keeps them on another device; the to-do list reminds them.

To restore, import the database dump into an empty database, then unzip the files backup from the same day: its `private` folder goes to `storage/app/private`, its `public` folder to the public uploads folder. `BACKUP-INFO.txt` inside the ZIP repeats these steps.

## Production checklist

- `APP_ENV=production`, `APP_DEBUG=false`, a unique `APP_KEY`, the correct `APP_URL` with HTTPS.
- `.env` is never committed; secrets (database, SMTP, SMS token) live only there or in System Settings.
- The scheduler cron is set up (see above).
- `storage` and `bootstrap/cache` are writable by PHP; `php artisan storage:link` has been run.
- Backups are downloaded regularly and a restore has been tried at least once.
- After each deploy: `optimize:clear`, `config:cache`, `view:cache`, then `php artisan osca:live-check` and the manual checks in [docs/LIVE_CHECKLIST.md](docs/LIVE_CHECKLIST.md).

## Project documents

| Document | What it covers |
|---|---|
| [docs/SeniorCare-Roles-and-Processes.docx](docs/SeniorCare-Roles-and-Processes.docx) | Each role's duties and every process, step by step |
| [docs/SeniorCare-System-Overview.docx](docs/SeniorCare-System-Overview.docx) | Overview of the system |
| [docs/SeniorCare-System-Features-and-Flow.docx](docs/SeniorCare-System-Features-and-Flow.docx) | Features and flow |
| [docs/LIVE_CHECKLIST.md](docs/LIVE_CHECKLIST.md) | What to check on the live server after each deploy and every week |
| [docs/flowcharts/](docs/flowcharts/) | Flowcharts per role (draw.io and printable PDF) |
| [docs/erd/](docs/erd/) | Entity relationship diagram (draw.io and PDF) |
| [docs/dfd/](docs/dfd/) | Data flow diagram (draw.io and PDF) |

## Code layout

| Path | What is there |
|---|---|
| `app/Http/Controllers` | One controller per portal or feature (`AdminPortalController` for the OSCA Head, `EncoderController`, `BarangayController`, `FederationPresidentController`, `SystemAdminController`, `SeniorPortalController`, …) |
| `app/Services` | Business rules kept out of controllers: pension roster matching, DSS prioritization, application routing, backups, reports, notifications, SMS |
| `app/Http/Middleware` | Role checks (`admin.role:…`), senior login, maintenance mode, portal language, page loader |
| `resources/views` | Blade views per portal (`admin/head`, `admin/encoder`, `barangay`, `federation`, `admin/system`, `senior`) and shared `partials` |
| `routes/web.php`, `routes/console.php` | Web routes grouped by role; scheduled jobs and console commands |
| `database/migrations` | Schema changes; additive and guarded so they can run on the live database |
| `lang/tl.json` | Tagalog text for the senior portal |
| `tests/Feature` | Feature tests per workflow |
