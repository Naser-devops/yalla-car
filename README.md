> **Repair release (2026-11-27):** Windows/XAMPP existing installation: see [Repair release and startup](docs/REPAIR_RELEASE.md). Use `Start-YallaCar.ps1` to preserve your existing key and uploads.

# YALLA CAR — Maintenance Candidate

**Start here:** [maintenance release notes and acceptance checklist](docs/MAINTENANCE_RELEASE.md). This is a repaired academic candidate, not a certified production release. The original Codex verification predates these changes.

For an existing installation, back up your database, `.env`, `storage/app` and Git working tree before copying updated source files. Preserve the original `APP_KEY` and private files locally. Never replace the current `.env` with the example. Update `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`, `APP_DEBUG=false`, and the explicitly disclosed Stripe USD test settings; run `php artisan optimize:clear` before restarting workers. No database reset is required.

For a clean installation, create an empty `yalla_car` MySQL/MariaDB database, copy `.env.example` to `.env`, configure the database, then run `php artisan key:generate`, `php artisan migrate`, `php artisan storage:link` and `php artisan db:seed --class=MarketplaceDemoSeeder`. Only generate a key for a NEW installation.

The ZIP includes the original Composer dependencies, locked manifests and a portable native-ES-module/CSS asset distribution generated from the repaired source. It excludes `node_modules`, `.git`, `.env`, private storage and logs. Run `composer install` if needed, `npm ci` and `npm run build` for the standard Vite build. The included portable asset distribution is not a verified Vite production build. Keep the scheduler and queue worker running for booking/payment expiry and refunds.

---

# YALLA CAR
Search. Book. Drive. Trust.

Laravel 12 / Blade / vanilla JavaScript / MariaDB academic rental marketplace. The existing V2 design, Arabic/English preference controls, RTL/LTR and themes are retained. Synthetic listings and Stripe TEST transactions only.

## Run locally (Windows / XAMPP)

Start MariaDB in XAMPP. From this project directory:

```powershell
composer install
npm ci
# On a NEW installation only: copy .env.example to .env, configure MariaDB, then php artisan key:generate.
# Never replace an existing APP_KEY: encrypted identity/bank fields depend on it.
php artisan migrate
php artisan storage:link
php artisan db:seed --class=MarketplaceDemoSeeder
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Open http://localhost:8000. If using the production build, remove a stale public/hot file left by a stopped Vite dev server. For live Vite development, run npm run dev in another terminal.

In separate terminals:

```powershell
php artisan schedule:work
php artisan queue:work --tries=5
```

Synthetic local accounts (not production credentials): admin@yalla.test, company@yalla.test, customer@yalla.test; password for each: YallaDemo!2026. Seeder skips existing accounts and never overwrites their passwords. DemoSeeder creates pending inventory; MarketplaceDemoSeeder additionally enables a clearly synthetic verified listing and fixture documents for presentation. Do not use demo seeders in production.

## Tests

```powershell
php artisan test:prepare-database
php artisan test
php tests/concurrency.php
php tests/migration-portability.php
npm run build
```

Tests use yalla_car_test with a hard guard. Feature tests roll back their own transactions. The standalone concurrency test leaves synthetic fixtures only in that test database. Migration portability testing drops/recreates the tested schema elements only in yalla_car_test. Never run reset or fresh migrations against yalla_car.

## Demonstration

1. Sign in at /admin/login; show real counts, customer create/edit/archive, search and audit events.
2. Register a company, upload private documents in /company/dashboard, review them at /admin/companies/approvals, approve the company, issue commission terms and accept them as its owner.
3. Create a vehicle, upload images/registration/insurance, review documents and verify it as admin. Select features and availability blocks in vehicle edit.
4. Search future dates, compare vehicles, view terms, request a booking as customer. Approve at /company/bookings.
5. Customer reviews the displayed payment quote and opens Stripe TEST Checkout after credentials are configured. Only signed verified events confirm the rental.
6. Use the rental passport link for pickup/return evidence and bilateral confirmation. Company starts/completes a rental at its allowed time. A completed rental permits one customer review.

## Handover

- [Final handover](docs/FINAL_HANDOVER.md)
- [Requirement coverage and progress](docs/IMPLEMENTATION_PROGRESS.md)
- [Architecture](docs/ARCHITECTURE.md), [request lifecycle](docs/REQUEST_LIFECYCLE.md), [API](docs/API.md)
- [Database](docs/DATABASE.md), [relationships and ERD](docs/RELATIONSHIPS.md)
- [Business rules](docs/BUSINESS_RULES.md), [security](docs/SECURITY.md), [tests](docs/TESTING.md)
- [Stripe setup and verification limits](docs/STRIPE_INTEGRATION.md)

Stripe credentials are not configured in this checkout. External Checkout/account eligibility/real test-card interactions remain unverified. No GitHub push, deployment, live charges or company payouts have been performed.
