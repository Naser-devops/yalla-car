> Historical Codex report, prior to maintenance. The latest maintenance verification and remaining blockers are documented in `docs/MAINTENANCE_RELEASE.md` (relative to project root). Historical results are not rerun results.

# Final handover

Project: YALLA CAR — local academic implementation on codex/full-stack-implementation. No remote push or deployment. Development database was preserved; only additive migrations and synthetic demo records were introduced.

## Delivered

Schema-backed models/enums/relations; secure sessions and expiring Sanctum tokens; active/role/ownership enforcement; real admin CRUD/Fetch/stats/audit; company documents and verification; commission offers/versioned acceptance; encrypted/masked bank information; fleet editing/images/features/blocks; eligible search/details/comparison; customer profile/bookings; transactional pricing/lifecycle/expiry; official Stripe TEST Checkout adapter, signed deduplicated events, persistent identifiers and refund limits; pickup/return passport; verified reviews; rules-based recommendations; local notifications and scheduler; automated tests and educational documentation.

## Schema

29 tables. Added stripe_webhook_events and payment session/intent/charge/quote columns; added refund charge units; added company offered commission/version. Existing CHECK/FK/unique constraints and accepted_at correction retained. Integrity down syntax now distinguishes MariaDB/MySQL; only MariaDB execution was verified. See SCHEMA.json.

## Evidence

See TESTING.md for commands/results and browser coverage. Verified baseline milestone commit f680721 contains models/auth/admin. Subsequent local commits record marketplace/payments and final handover; inspect git log --oneline for exact final IDs. Complete created/modified/deleted path inventory: CHANGED_FILES.txt. API endpoint inventory and Postman exports are in docs.

## Running and presenting

Follow README. Use localhost:8000, MariaDB, php artisan serve, schedule:work and queue:work. Demo accounts use synthetic yalla.test addresses and the documented local password. MarketplaceDemoSeeder publishes a synthetic listing with synthetic documents, never real licensing claims. Use a future available interval. Admin pages are protected; customer cannot visit company/admin areas. Stop at the missing-credential payment error until genuine Stripe test configuration is supplied.

## Honest limitations

The full external Stripe acceptance milestone is not complete without genuine test keys/signing secret and actual account/hosted Checkout tests. No real payments, payouts or external email were made. Existing pending attempts retain their original currency snapshots; use a new booking after changing test-currency configuration. The application is an academic submission, not a certified commercial launch. New screens retain V2 layout/styles but some labels display both languages simultaneously; dictionary-only localization is not exhaustive. Marketplace queries need optimization and load testing for larger inventory. Only selected browser paths/devices were inspected; backend tests are not a substitute for exhaustive UX or security audit.

## Recommended independent review

Review provider timeout/idempotency recovery, late events and refund races; company/document eligibility changes around payment; database lock ordering; private file authorization/retention; production HTTPS/cookies/secrets/backups; UI localization/accessibility; and search query scale. Stripe Connect should remain future work until geographic/business/regulatory eligibility is established.

Local implementation commits:

- 638e2d0 feat: complete rental workflows stripe test integration and verification
- f680721 feat: implement models authentication and database-backed admin workspace

Final verification: 37 tests, 192 assertions; independent concurrency and isolated migration portability checks passed; Vite build, Blade compilation, route inventory and diff whitespace checks passed. Documentation is saved in a subsequent local handover commit.
