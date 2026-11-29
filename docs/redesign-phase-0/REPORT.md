# YALLA CAR V3 — Phase 0 audit

28 November 2026 · Local workspace · No redesign implementation

## Decision

The public baseline and Phase 1 proposal are prepared; the protected-role audit is in progress. The original documented demo accounts all redirect to email verification. The user subsequently authorized dedicated QA registrations and normal company approval. Both new accounts were registered through the UI; the Customer account was verified using its real emailed signed link supplied by the user. Five Customer pages now have browser coverage. Company verification and manual existing Admin sign-in are pending. No authentication bypass, direct verification update, seeding, migration, booking, refund, or payment was performed.

Open [DESIGN-DIRECTION.html](DESIGN-DIRECTION.html) for the proposed visual direction, and [INTEGRATION.md](INTEGRATION.md) for the preservation contract. [INVENTORY.html](INVENTORY.html) contains every frontend file, route coverage, baseline screenshots and the page-by-page redesign plan.

## Environment and rollback

- Laravel 12.74.0; PHP 8.2.12; Node 24.21.0; npm 11.19.0; Vite 6.4.6; Tailwind 4.3.5.
- MariaDB process was already running. Started an additional local Laravel server at `127.0.0.1:8000`; existing port 8001 installation was not reconfigured.
- No Git repository exists in this directory. Created `rollback/frontend-baseline.zip` before running the build. It contains resources, public assets/build, favicon and frontend manifests/configuration. It excludes `.env`, databases, uploads, private files, vendor and node_modules. No commit was created.
- Restore by extracting the archive into a separate temporary directory, checking its contents, and copying only its frontend paths back to the project. This is a frontend rollback, not a database backup. Existing uploaded images are intentionally excluded and must remain untouched.
- SHA-256 verification: **93 frontend/assets/configuration files unchanged; 122 frozen backend/configuration/schema files unchanged.** The frozen manifest excludes generated bootstrap caches. Environment files were not edited or copied.
- Only `docs/redesign-phase-0/**` audit artifacts were added. `npm run build` regenerated `public/build/**`; Laravel/browser execution also produces ordinary runtime caches/logs/sessions. No application source was edited.

## Baseline verification

- `php artisan test --compact`: **65 passed; 393 assertions**, 5.06 seconds. The existing suite forces `yalla_car_test`; its database base class checks the database name and wraps tests in transactions. No test database preparation or schema reset was needed. Includes pricing, bookings, role authorization, documents, passport, password reset, Stripe SDK request contracts and signed webhook tests. These do not establish a fresh Stripe Sandbox browser checkout.
- `npm run build`: **passed**, 12 modules; CSS 24.78 kB / 5.61 kB gzip; JS 35.36 kB / 11.67 kB gzip. Initial sandbox attempt failed because esbuild could not read ancestor directories. The same command succeeded with approved tool escalation; no build configuration change was needed.
- Browser audit: **36 route attempts; 18 directly rendered destinations; 18 verification redirects.** The direct group includes 17 public/auth/error URLs and the actual email-verification page. A deliberately invalid reset token only demonstrates form rendering. The 404 is intentional.
- Checked all 36 attempts at **360, 390, 768, 1024, 1440 and 1920 px** in Arabic/RTL, plus English/LTR at 390 px. Protected-route screenshots show the verification gate, not the requested dashboard. Their successful HTTP status must not be interpreted as dashboard coverage.
- **110 screenshots** captured: 108 automated captures plus homepage MCP and English dark listing captures. Arabic at 390/1440 and English at 390 are recorded for every attempted route. Measurements exist at all six widths; screenshots are sampled at two widths.
- No horizontal page overflow, broken `<img>` assets or JavaScript page exceptions observed in this sampled run. No unexpected HTTP errors; the intentional 404 appears twice because of the language reload. CSS backgrounds were observed on the homepage; not every possible conditional asset/state was exercised.
- Axe WCAG A/AA baseline: each sampled destination reports `color-contrast`, targeting orange text in the header/footer wordmark (2.8:1 against white). Branding may qualify for the WCAG logotype exception; retain this as an automated flag and deliberately improve the palette. This is not a full accessibility certification. The repeated gate results are not independent dashboard audits.
- Browser interactions verified: comparison selection renders vehicle terms; sort query survives submission with dates; unmatched brand produces a real empty result; language sets English/LTR; theme toggles dark; mobile menu expands; native FAQ opens; Tab moves to the next summary; empty contact form fails native validity. No contact email was sent. Only one gallery thumbnail exists for the sampled car, so multi-image navigation remains unverified.

Evidence: `evidence/laravel-tests.txt`, `build.txt`, `browser-audit.json`, `frontend-inventory.json`, `routes.json`, `packages.json`, `module-exports.json`, and both verification manifests. `audit.cjs` is a repeatable, read-only UI harness using documented synthetic login accounts. Its initial runs encountered an ambiguous hidden login input and an HTML verification redirect; these harness errors were corrected and are retained in the run logs. The final run is `browser-roles-final.txt`.

## Rendered visual findings

1. **Homepage card proportions lack consistency.** At 1440 px the first track is 330 px and the second fills remaining space. The second listing's existing QA image becomes dominant. Source: `.inventory-preview` in refinement.css. Use a consistent vehicle-card grid and equal image ratios. Do not replace an actual listing image with a fabricated vehicle photograph.
2. **Search results underuse desktop space.** A single narrow card sits inside a very wide bordered panel while the filters consume a long vertical column. Mobile puts the long search/filter workflow ahead of results. Proposed solution: explicit results count, compact date context, predictable grid and a mobile filter drawer that preserves the same GET fields.
3. **The hero reads more as a destination banner than an automotive marketplace.** The scenic image and oversized heading dominate; the vehicle is barely visible. Use stronger automotive framing, a smaller amount of copy and a prominent functional search area.
4. **Card repetition flattens hierarchy.** Categories, benefits, process, forms and results use similar rounded panels. Alternate open editorial sections, thin dividers and purposeful functional surfaces.
5. **Typography and localization are uneven.** Public pages have a consistent Cairo base, but source templates and generated workflows contain mixed bilingual labels, enum values and raw field keys. Current translation dictionaries correct some of these at runtime; remaining mixed content is visible in comparisons and must be reviewed per locale. Smart Finder explains implementation details to customers. Replace technical presentation copy with helpful task copy, without claiming external AI.
6. **Company/Admin visual quality cannot yet be scored.** Source inspection shows a long company dashboard combining agreement, documents, profile and bank forms; admin tables/edit forms are constructed in JS; booking/payment cards are also built in JS. A Blade-only redesign would miss substantial visible UI. The verified Customer form presents real pricing and separate deposit correctly, but needs stronger field grouping and a more compact mobile summary. Payment-result screens retain mixed-language headings/copy.
7. **Title coverage needs consistency.** Several role templates inherit the generic base title. Establish page titles as part of each page acceptance check.

## Performance baseline

Chrome DevTools MCP measured one local, unthrottled homepage reload: **LCP 302 ms**, TTFB 149 ms, **CLS about 0.07** (worst cluster 0.0653). This is a local lab observation, not production or mobile performance evidence. No field data or interaction latency baseline is available.

DevTools attributes the shift cluster affecting navigation/main content to possible Cairo web-font loading. Its image-delivery insight estimates roughly **637 kB** of avoidable image bytes. Investigate responsive image sizing and fixed image dimensions; self-host licensed fonts and tune fallback metrics after approval. Browser console was empty and all 13 listed homepage requests succeeded. The trace export path was rejected by the MCP tool's workspace mapping; the trace was successfully recorded/analyzed without file export. The summarized findings are retained in `evidence/performance.json`.

## Libraries and compatibility

Installed versions match the brief: GSAP 3.15.1, Lenis 1.3.29, Embla 8.6.0, PhotoSwipe 5.4.4, Lucide 1.83.0, Playwright Test 1.65.1, Axe integration 4.14.1. Node meets the declared engines. None of the five motion/gallery/icon packages is imported by the current application entry point.

An isolated esbuild browser bundle, outside application resources, verified actual import shapes in Chromium: `gsap.to`, `ScrollTrigger.create`, Lenis, EmblaCarousel, PhotoSwipe, PhotoSwipeLightbox and `createIcons` are callable; Lucide `Car`/`ArrowRight` are icon data objects. Lucide must use its actual data exports and rendering API rather than assume a React component interface. CommonJS Embla is itself a function; browser ESM default import was separately verified. This smoke test proves import/evaluation compatibility, not all interaction behavior.

Context7 consulted current official GSAP, Embla and PhotoSwipe documentation. It explicitly did not have the exact requested versions indexed. Validate version-specific methods against installed code before implementation; do not assume the documented Embla accessibility plugin is installed. Native scrolling remains the default; simply having Lenis installed is not a reason to use it.

Playwright MCP, Chrome DevTools MCP, Context7, Node REPL and CUA REPL were all used. CUA confirmed available surfaces; browser execution was handled by purpose-built Playwright/DevTools tools. Node REPL verified packages/exports; its browser launch was sandbox-blocked, so browser automation ran through the installed Playwright CLI script with approved escalation. Chromium is the tested rendering engine. Firefox, WebKit and real iOS/Android browser behavior remain acceptance work, not assumed passes.

## Dedicated QA continuation

At the user's explicit request, normal registration created `Phase 0 QA Customer` and `Yalla Phase 0 QA Company` with the supplied Gmail aliases. The Customer signed verification link completed normally; no signed URLs, passwords or session cookies are saved in the audit report. Five Customer routes were captured at Arabic 390/1440 and English 390, with all six Arabic widths measured and Axe run. All rendered at 200 without overflow or page exceptions; the same wordmark contrast flag remains. Evidence: `evidence/verified-customer.json` (15 additional baseline screenshots).

Read-only quote interaction: changing return from 30 November to 1 December updated the server quote from 27.500 to 53.000 JOD (HTTP 200). An invalid earlier return disabled submission and displayed the date-validation message. No booking was submitted. Customer booking history is genuinely empty; payment-result routes were inspected without claiming a payment occurred.

Five synthetic PDF documents have been prepared for the requested company approval workflow; each prominently states it is not a real license, identity or bank document. These are local QA fixtures only. Upload/review/approval remain pending Company verification and Admin access.

## Coverage gaps and backend observations

- **Access blocker:** original demo accounts remain unchanged. The new Customer is verified; the new Company's emailed signed link and the user's existing Admin session are still needed. Do not reset existing passwords or mark users verified directly.
- Vehicle edit, passport/evidence, review eligibility, and state-specific booking/payment screens require authorized existing records. Source reviewed; no authenticated browser coverage claimed.
- Stripe Sandbox checkout was not repeated in Phase 0. Existing automated Stripe tests pass. Preserve the user's prior live Sandbox test result as prior evidence, distinct from this audit. A future regression must use verified local accounts and Sandbox only.
- No confirmed backend defect was established. The verification gate is expected authorization behavior, not a frontend bug. Existing records include explicitly marked QA inventory; do not delete, disguise or promote it as real customer evidence.
- The requested wish list includes standalone customer overview, notifications, reviews, admin settings and analytics screens that do not all exist as routes. Reviews live inside passport/details, activities inside admin overview, financial summaries inside earnings/payments, company settings inside company dashboard. Restyle those existing surfaces; no invented routes, notifications API, charts or metrics.

## Approval gate

Review the proposed “Jordan, in motion” direction: deep evergreen, warm limestone, restrained copper, bilingual sans typography, editorial public pages and compact operational workspaces. Approving the proposal authorizes Phase 1 only. Phase 2 and each subsequent major phase still need their own review with changed files, before/after/responsive screenshots, regression results and unresolved issues.

There are no redesign “after” screenshots in Phase 0. The design board is a proposal artifact, not a replacement interface or implemented website. Full Phase 0 sign-off should acknowledge the protected-page blocker or wait for verified test access.
