> Historical Codex report, prior to maintenance. The latest maintenance verification and remaining blockers are documented in `docs/MAINTENANCE_RELEASE.md` (relative to project root). Historical results are not rerun results.

# Integration QA — original Laravel 12 + approved V2

## Passed

- Supplied Laravel runtime reports `Laravel Framework 12.74.0` via `php artisan --version`.
- All 53 approved Blade files retained: 52 byte-identical to V2, one base layout changed only for Vite and URL wiring.
- All 28 named `Route::view` routes byte-identical to V2; 404 view retained.
- All eight original UI source modules/stylesheets relocated to `resources/css` and `resources/js` with only import/path wiring changes. All approved images, SVG and dictionaries byte-identical.
- All 25 original Laravel scaffold files checked under app, database, config, bootstrap and tests are byte-identical (excluding generated runtime caches and SQLite).
- Static `@extends`, `@include`, named route, local rendered asset references and PHP/JS syntax checks passed.
- Actual Laravel HTTP kernel rendered 28 routes (HTTP 200), and unknown route (HTTP 404). This was an isolated CLI harness: temporary `mb_split` compatibility shim and a temporary Vite hot URL allowed rendering in the restricted environment. Neither is shipped.
- Isolated Chromium visual/interaction checks with actual Laravel-rendered markup and inlined local source assets: six key pages × three widths (390, 768, 1440) × two languages × two themes = 72 combinations. No observed JS page errors, horizontal overflow or broken images in those combinations. Menu, gallery, comparison dialog, date-context links, booking tabs/details, document preview, password visibility and FAQ interactions also passed. Google Fonts loading was not exercised.

## Not verified / blockers

- Full Vite dev server and production build could not be run: npm registry DNS resolution failed. No fake lockfile, manifest, hot file, or npm dependencies are shipped.
- Unmodified PHP runtime testing and full PHPUnit were limited by missing PHP mbstring and DOM/XML extensions. The isolated HTTP kernel results above are not an end-to-end normal server test.
- Normal browser navigation to localhost was blocked by the environment. The isolated browser test does not establish live network integration or a full accessibility certification.
- Run `composer install`, `npm install`, `npm run build` (or `npm run dev`), `php artisan serve` on your machine before final acceptance. No DB migration is needed for viewing the frontend.
