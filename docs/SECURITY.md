# Security controls and review boundaries

Session login regenerates the session; logout invalidates it and revokes tokens. Passwords use Laravel hashing. Password resets revoke database sessions/tokens. Sanctum tokens have an eight-hour expiry; active-account checks apply every request. Login/token/reset actions are rate limited. Browser Fetch includes same-origin cookies and CSRF headers; tokens are never written to browser storage.

The external /api/v1/stripe/webhook is the sole payment event ingress. It is outside browser stateful middleware and verifies the raw body signature and timestamp with Stripe's SDK. Invalid signatures, live-mode events and mismatched identities/amounts/currencies are rejected. Success redirect has no mutation. Unique session/intent IDs, durable idempotency keys, event IDs, and row locks prevent duplicate processing.

Public input cannot assign roles, ownership, verification or booking totals. Eloquent guards protected fields; trusted code uses explicit forceFill only with validated/server-calculated values. Queries use bound parameters and allow-listed sorts. Blade escapes values; dynamic JS uses textContent/DOM nodes, not injected HTML.

Private documents, bank details and inspection evidence are never publicly linked. Download endpoints authorize parent ownership and use server-stored paths. MIME/size validation accepts restricted upload types and random storage names; files are served as attachments with no-sniff headers. Public car images are separate. License/document numbers, IBAN and holder names use encrypted casts and are hidden from JSON. Keep the original APP_KEY secure and backed up; rotation needs a planned re-encryption process.

Audit entries contain action/reference only, not passwords, tokens, licenses or full IBANs. Notifications use Laravel's local log mailer and safe references. Contact messages intentionally go to the local development mail log; do not put credentials or identity documents in that form. Debug output was disabled in the working .env; .env is not committed.

No deployment, external penetration testing, Stripe Live Mode, transfers, payouts or Connect onboarding was authorized or performed. Independent review should focus on gateway timeout recovery, refund state transitions, lock ordering, privacy/retention, production cookie/HTTPS configuration, and query performance. The tests are evidence, not a security certification.
