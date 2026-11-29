# Educational request lifecycle

## Admin customer creation

The existing Blade admin layout renders a real editor. admin.js gathers fields and api.js sends POST /api/v1/admin/users with the session cookie and X-CSRF-TOKEN. Sanctum resolves the session; active and role middleware reject unauthorized callers. AdminRecordRequest validates fields and forbids role escalation. AdminController opens a transaction, creates a customer through User, records ActivityLog, and returns RecordResource with HTTP 201. Hidden password fields never enter JSON. JavaScript reloads the paginated list and displays server validation errors when needed. Updating/archiving uses Policy authorization and PATCH/DELETE; archival preserves historical foreign keys.

## Company isolation

The session identifies User. User::company uses owner_id explicitly. Fleet creation assigns that company ID on the server. Existing records pass RecordPolicy::manage and action-specific checks. Even if a company alters a URL or payload to reference another tenant, the backend denies the request. Historical belongsTo relations use withTrashed so archived owners/cars remain identifiable in past bookings.

## Booking

Browser → POST /api/v1/bookings → Sanctum/active middleware → RentalController validation → BookingService → transaction/vehicle lock → AvailabilityService → Car/Company/documents/agreement queries → integer pricing and snapshot → Booking + BookingStatusHistory + ActivityLog → commit → RecordResource JSON → booking history page.

The car is the shared mutex for competing reservations and manual blocks. The second transaction waits, then rechecks the first committed reservation. The standalone concurrency test demonstrates one winner/one rejection on MariaDB. Date intervals are extended by preparation time; actual late returns extend occupancy. Company approval changes pending to awaiting_payment and starts a new payment deadline.

## Stripe

The customer obtains a server quote, sees its charge currency and amount, and explicitly accepts. Checkout creation verifies ownership and booking state. PaymentService persists a payment reference/idempotency key/conversion snapshot before the external request. StripePaymentGateway uses stripe/stripe-php Hosted Checkout; only test keys are accepted. The returned URL redirects the customer to Stripe; card data never crosses Laravel.

A Stripe POST brings the raw body and signature. StripeController verifies it. PaymentService locates the stored session, retrieves the PaymentIntent, compares metadata/ownership/booking/amount/currency and test status, locks car → booking → payment, checks event deduplication and availability, then records payment and confirms the booking atomically. A late success is retained as a real verified TEST payment but reserved for refund; it never reactivates an expired/conflicting booking. The success page only tells the customer to wait for verification.

## Refund

Cancellation uses the booking's snapshotted policy. Refund reservation locks the payment and counts pending, processing and completed amounts against eligibility. A queued ProcessRefund calls Stripe with the persisted refund key. Responses/webhooks update lifecycle and finance summaries. Transport failures preserve the same key for retries. Requests older than the safe idempotency window require provider reconciliation instead of blindly retrying.

## Inspection

Company submits condition → PassportController authorizes booking ownership and state → transaction locks the booking/inspection → private evidence is stored with a server SHA-256 hash → participants review/download through authorized endpoints → each confirms → edits are blocked once either confirmation exists. Disputes preserve evidence and allow admin notes. Hashes show byte integrity, not real-world authenticity.
