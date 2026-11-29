> Historical Codex report, prior to maintenance. The latest maintenance verification and remaining blockers are documented in `docs/MAINTENANCE_RELEASE.md` (relative to project root). Historical results are not rerun results.

# Verification record

Executed on Windows, PHP 8.2.12, Laravel 12.74.0, MariaDB 10.4.32.

- php artisan test: 37 tests / 192 assertions passed at handover preparation. Covers authentication, privilege prevention, inactive/expired tokens, throttling, CSRF, admin CRUD/audit, tenant isolation, private documents, company registration, versioned agreements, bank encryption/reverification, server pricing, overlap/expiry, late return turnover, snapshot cancellation policy, inspection immutability, review eligibility, role page rendering, webhook signatures/identity/amount/currency, duplicate/out-of-order events, late payments, refunds and explicit USD conversion.
- php tests/concurrency.php: two independent PHP/MariaDB processes, exactly one created booking and one conflict.
- php tests/migration-portability.php: isolated down/up of integrity constraints and both new migrations passed. No development database reset.
- npm run build: Vite build passed.
- php artisan view:cache and route:list: passed; page tests actually render the integrated views (view:cache alone does not execute them).
- Scheduler commands rentals:expire and documents:remind executed; scheduling inventory checked. Queue worker is required for refunds; automated payment tests use an injected fake gateway; additional contract tests run the official Stripe SDK with an intercepted HTTP transport, never actual Stripe.

Browser evidence: admin login, real dashboard counts and customer creation; customer search→details→booking; company approval; customer payment quote and correct missing-credential failure with booking unconfirmed; mobile 390px dark RTL and desktop language switching. At checked mobile widths, content bounding boxes remained within the viewport. A stale Vite hot marker was discovered and removed. Missing-Stripe 503 is expected; no other console errors in the checked booking workflow. Screenshot: qa-mobile-dark.png (captured before final copy refinements).

Not claimed: real Stripe account/currency eligibility, hosted success/decline cards, actual Stripe CLI deliveries, external email delivery, exhaustive device/accessibility audit, production load testing, or MySQL-server execution. No external penetration test was performed.

Final SDK contract checks confirm Checkout metadata, integer amount/currency, stable idempotency headers and the actual Refund object shape (no livemode property). Live-key prefixes are rejected before network access. Document replacement without an issue date, reminder deduplication, payment cancel/success non-mutation and failed-payment handling are covered. Final homepage browser check found one genuine database-backed synthetic card and no broken images.
