# Implementation plan

Baseline: clean main at fbb0adc; Laravel 12, Sanctum installed; 24 migrations applied; two scaffold tests pass. Existing Blade V2 is the visual baseline. No remote configured. Work is local on codex/full-stack-implementation.

1. P0: schema-aligned models and enums; safe test database; session and token authentication; role and active-account enforcement; admin APIs and Fetch integration; synthetic fixtures and tests.
2. P1: company verification, private documents, fleet, marketplace and transactional booking lifecycle.
3. P2: official Stripe test Checkout, signed idempotent webhooks and refunds; inspections, reviews, recommendations and notifications.
4. P3: browser checks, security tests and educational handover.

Development database is never reset. Existing migrations remain intact. Add schema only when required. No publication, real charges or payouts. Stripe account communication requires real test credentials and will be recorded separately from automated gateway tests.
