# YALLA CAR — Maintenance candidate | 27 November 2026

This maintenance candidate is derived from the user's Yalla-Car(1).zip. Original archive untouched. No database migrations were added or removed, no live payment was performed, no remote was modified. The source schema and original design tokens/CSS foundation remain intact. The historical Codex reports (37 tests, 192 assertions) predate this maintenance and are not evidence that this candidate passes the database suite.

## Audit disposition

| Audit | Change in this candidate |
|---|---|
| 001 | Excluded real .env, private uploaded files, logs, caches, Git history and machine-specific node_modules from delivery. Preserve the existing key locally for existing data. |
| 002, 009 | Replacement approval atomically supersedes an old verified document; rejected/new pending submissions do not remove current verified documents. Eligibility checks issue dates. Conditional tax/authorization applicability remains a business decision. |
| 003, 004 | Example uses database sessions/queue; separate current web session, current bearer token and all-token revocation. Existing installations must update configuration. |
| 005, 008 | Missing company workspace fails gracefully; company archival retains historical workspace and car archival preserves live reservations; existing booking pickup does not depend on new-listing eligibility. More concurrency and archived-account workflow testing is required. |
| 006 | Explicit per-model API field/loaded-relation allowlists; hidden provider IDs, keys and checkout URLs. |
| 007 | Both car identity edit paths invalidate documents, require reverification and block identity changes during live reservations. |
| 010–013 | Earliest pickup covers approval/payment window; company owner approves; pickup/return require confirmed evidence or documented admin dispute review; 30-minute no-show grace is a provisional new default. |
| 014–018 | Retry terminal failed attempts using a new stable idempotency key; unresolved attempts reuse existing key; no confirmation from redirect; late/ineligible payments are individually refunded; signed timestamp used with state/availability recheck; provider expiry stays separate from the internal deadline; example uses database queue; invalid gateway config fails closed. Real provider reconciliation remains to test. |
| 019–023 | Restored data-bound gallery, V2 price-summary and vehicle-card components, rental steps and detail panels; server quote shared with booking calculation, accepted amount validated when supplied; same datetime context through search/detail/checkout/login. |
| 024–025 | Expanded comparison and page-scoped session selection (display-only, not authoritative pricing), role-aware navbar and logout. |
| 026–027 | Improved booking card markup and localized new components; full original booking detail/tab experience and complete all-page translation/accessibility parity are NOT verified or fully restored. |
| 028–029 | Authorized inline evidence previews, paired views by angle, stable confirmation timestamps, protected disputed evidence, state-appropriate forms. |
| 030–032 | Storage link documented, deterministic image position ordering, unused replaced image cleanup after commit. |

## Verification performed here

- Laravel 12.74.0 bootstrap succeeded with existing Composer dependencies.
- 142 PHP source files (including application, bootstrap, configuration, routes, migrations, scripts and tests) passed `php -l`.
- All JavaScript source and checked scripts passed `node --check`.
- All 62 Blade templates were compiled using Laravel's actual Blade compiler; generated PHP passed syntax checking.
- Five direct smoke checks passed: server price and day ceiling, Amman period round trip, private payment serialization, checkout route and evidence route. Registered 94 routes. Direct smoke checks used a temporary `mb_split` shim because this container lacks mbstring; shim is NOT in the deliverable.
- A temporary local HTTP smoke check using the same shim and file sessions rendered /login, /about and /smart-finder with HTTP 200. This is not DB integration or browser acceptance. The actual Chromium navigation was blocked by the execution environment (ERR_BLOCKED_BY_ADMINISTRATOR).
- New/updated Laravel regression tests cover renewal, quote parity, role approval, inspection gate, intended URL, token logout and payment retry. **Not executed here**: PHPUnit requires missing dom/mbstring/xmlwriter extensions; MariaDB/PDO MySQL also unavailable.
- `npm ci --offline` failed due to uncached packages; online retry timed out. `npm run build` has NOT been verified. Included portable browser-native CSS/ESM assets are copied directly from the new sources with a content-hashed manifest. They are NOT a Vite production build. `node scripts/prepare-portable-assets.mjs` reproduces them; standard `npm ci && npm run build` replaces them.
- Stripe supported-currencies page (https://docs.stripe.com/currencies) did not list JOD when checked. Actual provider adapter now requires explicit USD TEST presentment; sample fixed academic conversion is 1.4 USD/JOD, displayed before payment. The internal ledger remains JOD to 3 decimals. No actual account/Stripe Checkout, webhook delivery or refund tested. Test credentials and worker/scheduler required.

## Remaining acceptance gates (do not claim 100% or zero regression)

1. Back up existing DB, `.env` and `storage/app`. For a clean install, create MySQL/MariaDB DB, copy example config, generate key once, migrate and seed synthetic fixtures. For an existing install, preserve its key/uploads and update the documented configuration. Never run destructive migration resets against development data.
2. `composer install`, `npm ci`, `npm run build`, `php artisan optimize:clear`, `php artisan storage:link`, `php artisan migrate:status`; ensure Laravel is accessible with XAMPP PHP extensions enabled. Start `php artisan serve`, `php artisan queue:work --tries=5`, `php artisan schedule:work` in separate terminals.
3. `php artisan test:prepare-database` then `php artisan test` and `php tests/concurrency.php` and `php tests/migration-portability.php` using the guarded test DB only. Review failing tests before release. Do not overwrite existing data or encrypted records. Recheck provider retries, late successful events, duplicate payments/refunds and cross-tenant isolation.
4. Run complete browser QA for all pages and device sizes, themes/languages, keyboard interactions, form errors and console/network errors. In particular review booking details/tabs, dashboard parity, mobile navbar, comparison, quotes and passport evidence.
5. Verify real Stripe TEST credentials/signing secret via Stripe CLI and run card success/decline/refund/expiration flows. No production credentials or money. Reconcile pre-existing unresolved attempts before changing charge currency.
6. Remaining scope: complete V2 parity for all views, exhaustive localization, conditional document rules, search scalability and controller/JS refactoring, full security/regression testing and legal/production acceptance. AI damage detection is not implemented; rules-based finder remains accurately labeled. No GitHub push or AWS deployment.

No claim of commercial readiness, exhaustive security, zero regression or complete academic acceptance is made. See README, API, BUSINESS_RULES and STRIPE_INTEGRATION for operating instructions.
