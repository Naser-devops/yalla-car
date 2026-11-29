# Repair release — 27 November 2026

This release repairs the supplied `Yalla-Car-Maintenance (1).zip` in place on a separate copy. Laravel 12, the 26 existing migrations, Blade layout, current database and Stripe TEST design are retained. No schema changes, data resets, seed operations or remote Git operations were performed.

## Run against the existing local database (Windows/XAMPP)

1. Keep `Yalla-Car2` and its `.env` and uploads. Stop its Laravel server and queue/scheduler processes. Start XAMPP MySQL. Keep a database backup.
2. Extract the archive to a separate `Yalla-Car-Repaired` folder. From PowerShell in the folder containing `artisan`, run:

   ```powershell
   powershell -ExecutionPolicy Bypass -File .\Start-YallaCar.ps1 -PreviousProject "C:\Users\Orange\Desktop\Yalla-Car2"
   ```

   The included `.env` contains local host, database, session, queue and TEST settings but intentionally no APP_KEY or Stripe secrets. The launcher copies the original key, existing connection settings, optional test credentials, and original public/private uploads locally if the new key is empty. It does not display secrets or run migrations, seeders or destructive commands. It clears local caches, creates the storage link, checks migration status, and starts the application on port 8001. Do not generate a fresh key for existing encrypted data. If the key has already been set in the new `.env`, the import is skipped; verify it matches the original and copy uploads separately as necessary.
3. Open http://127.0.0.1:8001 in a private browser window. The prepackaged portable browser assets are synchronized with this release; they are not a Vite bundle. For the standard production build, run `npm ci` then `npm run build` in the new folder. No npm install is required to start the portable assets.
4. Use existing accounts and inventory. For actual Stripe TEST Checkout configure test-only credentials, Stripe CLI signed webhook forwarding, queue worker and scheduler. Never use live money. No test keys are invented or included.

## Changes
- AuthController now negotiates native browser HTTP 303 redirects versus JSON responses for Fetch clients; login, logout, registration and password reset preserve the existing session security. Contact and forgot-password native forms receive session notices.
- POST `/booking` is a CSRF-protected customer web endpoint; the existing `/api/v1/bookings` JSON contract is unchanged. The server parses Amman local timestamps, requires the accepted quote, calls the existing transactional BookingService, and sets a one-request success notice and booking reference only on success. Native submission redirects with 303; Fetch receives the redirect target and performs same-origin navigation.
- The customer booking list renders from the database before enhancement by Fetch, with ownership scope, empty state, and pagination. The checkout no longer sends form values as GET query parameters when scripts are disabled. Other identified JS-only forms explicitly use POST to avoid GET leakage; these still require JS to perform their intended actions.
- API form handling disables repeated submissions, handles session expiry, and fixes empty `data-reload` attributes. The booking UI prevents duplicate submissions, rechecks changed quotes and handles back/forward restoration. Login/header, mobile wrapping, focus-related guard checks, favicon, translated search option values, and visible status messages are improved without redesigning V2.
- Added BrowserFormTest.php (native auth/booking, JSON booking, changed price) and browser-submit.mjs (actual JS module with mocked browser/fetch environment).

## Evidence from this repair environment
- 145 application/config/route/database/test/script PHP files pass php -l; 63 templates compile using the actual Laravel Blade compiler and generated PHP passes lint. A temporary mb_split shim was needed for these non-DB checks; it is not shipped.
- JavaScript syntax checks pass; `node tests/browser-submit.mjs` passes mocked validation-error, successful redirect and duplicate-submit checks. The Laravel controller response-negotiation smoke checks pass for HTML and JSON; the protected POST route exists, and timezone normalization passes. 95 routes are registered.
- Static literal Blade include/extends and asset references resolve; the three translation JSON files parse. A temporary HTTP server returned 200 for /up, /login, /register, /company/register, /admin/login, /about, /contact, /faq, /for-companies, /terms, /privacy, /smart-finder and /forgot-password; unauthenticated /customer/bookings redirected (302). These HTTP checks used temporary file sessions without the database.
- Not verified: authenticated end-to-end workflows with MariaDB, full PHPUnit, browser UI/console/responsive QA (Chromium navigation blocked by environment policy), Windows PowerShell launcher execution, normal Vite build (offline npm cache missing packages), real Stripe TEST payment/webhooks/refunds. The existing tests must be run using the isolated `yalla_car_test` database, never `yalla_car`. Previous maintenance limitations not directly addressed remain open, including complete design parity and localization. No claim of exhaustive audit, zero regression or 100% acceptance.

## Acceptance checks on Windows
- Login as a customer; ensure the header shows logout, not login. Search eligible cars and submit a booking for future dates. Expect /customer/bookings, a green success notice and the matching pending booking reference. Refresh: the one-time notice disappears and the booking stays. With JavaScript disabled, the native POST should redirect and display the record too. Re-enable JS for management.
- Test invalid inputs, outdated prices, double-clicks, login/logout, company approval and admin flows. Use browser DevTools Network/Console and responsive widths. Run `php artisan test:prepare-database`, `php artisan test`, and `node tests/browser-submit.mjs` after verifying the isolated test database configuration. Do not run `migrate:fresh` against the original database.
