# Architecture

This is the original Laravel monolith, not a new application. Blade renders page structure; Vite bundles the existing CSS and vanilla Fetch modules. MariaDB owns durable business state. LocalStorage contains only language/theme preferences.

## Main files

- routes/web.php: pages, session authentication and contact/reset workflows. Authenticated page routes apply active-account and role middleware.
- routes/api.php: versioned REST endpoints, Sanctum, role boundaries and the dedicated Stripe webhook.
- bootstrap/app.php: stateful Sanctum, middleware aliases and safe Stripe HTTP error responses.
- app/Providers/AppServiceProvider.php: gateway binding, policy registration, stable morph aliases and rate limits.
- app/Models: 18 business models with explicit relationships, guarded workflow fields, enum casts, private/encrypted fields and historical soft-deleted associations.
- app/Enums: backed enums copied from actual database ENUM definitions.
- app/Http/Requests/AdminRecordRequest.php: admin CRUD validation and server-only field restrictions.
- app/Policies/RecordPolicy.php: admin and tenant/customer ownership decisions. Controllers add action-specific role restrictions.
- app/Http/Controllers/AuthController.php: registration, sessions, tokens, password reset and revocation.
- AdminController: searchable/paginated CRUD, archival, statistics and audits; no arbitrary financial edits.
- DocumentController: private upload, history-preserving replacement, download and review.
- CompanyWorkspaceController: profile, agreement acceptance, encrypted bank submission, fleet, images and blocks.
- AgreementOfferController / BankReviewController: admin-only commission offers and masked bank review.
- MarketplaceController: eligible inventory, search, sorting, pagination and deterministic recommendations.
- RentalController: booking HTTP validation, role-filtered history and status requests.
- StripeController: quote acceptance, Checkout, signed webhooks and admin refund requests.
- PassportController: inspection evidence, confirmations, disputes, admin notes and completed-rental reviews.
- AccountController: customer profile and verified completed-rental finance summaries.
- app/Services/BookingService.php: state machine, pricing snapshots, vehicle locks and atomic histories.
- AvailabilityService: eligibility/documents, temporary holds, turnover, late returns and external blocks.
- Money: exact integer fils, decimal rendering and half-up percentage rounding.
- PaymentService: durable attempts, amount/identity reconciliation, webhook deduplication and refund reservation limits.
- StripePaymentGateway / PaymentGatewayInterface: official SDK adapter; tests inject an isolated fake adapter.
- VerificationService: required current documents through rental end in Asia/Amman.
- ActivityLogService: safe audit descriptions and development notifications after transaction commit.
- app/Jobs/ProcessRefund.php: idempotent queued refund processing with bounded retries.
- app/Console/Commands: booking expiry, document reminders and guarded test DB preparation.
- resources/js/api.js: same-origin Fetch, CSRF, JSON/errors and form serialization; admin.js, documents.js, rental.js, workflows.js connect their respective pages.
- database/factories and seeders: synthetic relational fixtures; no real identity or financial credentials.

## Design choices

Business state changes are explicit service/controller operations, not client mass assignment. Financial and booking records remain durable; users/companies/cars archive via soft deletes. API Resources serialize model data with sensitive attributes hidden. Some simple operations intentionally use Request::validate directly rather than one class per tiny form. Controllers for bank/inspection workflows still contain transactional business logic; extraction into focused services is a future maintainability improvement, not a hidden dependency.

Marketplace eligibility filters a bulk eager-loaded candidate collection in PHP before paginating. Documents, agreements, bookings and blocks are loaded together, avoiding per-car eligibility/availability query loops. This is suitable for academic inventory; before scaling, move predicates into shared SQL scopes and benchmark memory/query costs.
