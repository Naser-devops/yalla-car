# Stripe TEST integration

Official Composer dependency: stripe/stripe-php ^23.1 (installed 23.1.0). The ledger is always JOD with three decimals. No Connect/payouts/live mode.

## Configure

Set only in untracked .env:

```dotenv
PAYMENT_GATEWAY=stripe
STRIPE_KEY=
STRIPE_SECRET=
STRIPE_WEBHOOK_SECRET=
STRIPE_TEST_CURRENCY=USD
STRIPE_TEST_USD_RATE_MICROS=1400000
```

Use genuine account test keys (sk_test_ or rk_test_) and a signing secret for the local endpoint. Do not paste credentials into docs or commits. Run php artisan config:clear after changing configuration.

## Local external verification still required

No Stripe secret or webhook secret was configured during implementation; no actual Stripe account, test-card charge, decline or external refund was verified. Stripe CLI availability/account login was not established. After configuring credentials:

```powershell
stripe listen --forward-to localhost:8000/api/v1/stripe/webhook
php artisan queue:work --tries=5
php artisan schedule:work
```

Copy the CLI-issued signing secret into .env locally, restart workers, create an approved future booking and use its actual Checkout. Test success/decline/cancellation/expiry and confirm server state. Generic CLI fixture events without this application's session/metadata are correctly rejected. Keep test mode on.

## Currency

The ledger remains JOD in integer fils. The official Stripe supported-currencies documentation does not list JOD in the retrieved list (reviewed 2026-11-27); the real adapter therefore fails closed on direct JOD presentment rather than guessing the provider minor-unit precision. The default example uses explicit USD TEST presentment with a synthetic fixed rate of 1.4 USD/JOD, not live FX. Verify account support and use an authorized test account. The UI displays the JOD ledger and exact converted USD charge and requests acceptance. Provider minimums/actual account communication still require Stripe testing. Internal fake-gateway tests may use JOD directly; that is not provider validation. Existing pending attempts retain their original conversion snapshot; reconcile an old attempt before making another.

Conversion: USD cents = round_half_up(JOD fils × rate_micros / 10,000,000). Partial refunds use cumulative proportional charge-currency rounding, so the final full refund exhausts exactly the captured charge amount. Refunds below the provider currency's precision are rejected. Real provider minimums and currency restrictions still need the configured-account test.

## Expiration

Stripe permits Checkout expiry 30 minutes to 24 hours after Session creation. The application deadline remains 30 minutes after company approval, which may be sooner than Stripe's minimum by checkout time. Persisted provider sessions request 60 minutes after attempt reservation for retry stability. This is NOT a longer application deadline; the scheduler closes the provider session at the original 30-minute internal deadline. rentals:expire closes sessions at the application deadline; webhook confirmation checks the signed event timestamp, booking state, pickup time and current availability; an ineligible or duplicate late payment is refunded individually. A confirmed failed attempt may be retried with a fresh idempotency key while the booking remains eligible; unresolved attempts reuse their original key. A prolonged first request can still require reconciliation/new booking; do not extend the approved deadline silently.

## Integrity

Payment attempt is persisted before the network request. Its stable idempotency key survives timeouts; retries reuse it. Session/intent IDs are unique. Raw signed events are deduplicated in stripe_webhook_events in the same transaction as ledger updates. Completed events require paid status and a retrieved succeeded test PaymentIntent matching booking/user/payment metadata, amount and currency. Out-of-order failed/expired events cannot downgrade paid records. The success redirect cannot confirm anything.

Refund reservation persists before network calls and counts all reserved amounts. ProcessRefund is queued after commit; admin may also submit full/partial requests with a UUID idempotency key. Refund events reconcile provider identity, amount and currency. Keep the worker running and inspect failed jobs; initiation within three business days is a target, not a promise of customer receipt.

Tests substitute Tests/FakePaymentGateway only through the test container. There is no simulated-success payment button in the running app. External credentials remain a configuration blocker, not a reason to fake payment.

Official references: [Checkout Session expiration](https://docs.stripe.com/api/checkout/sessions/create), [currencies](https://docs.stripe.com/currencies), [webhook signatures](https://docs.stripe.com/webhooks/signature). Stripe Connect is a future extension subject to account geography, verification and regulatory eligibility.
