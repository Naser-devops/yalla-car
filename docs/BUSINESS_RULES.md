# Business rules

- Roles: admin, company owner, customer. Public registration never creates administrators. Inactive/suspended/deleted users cannot use sessions or tokens.
- Required company documents: registration, business license, transport license, signatory ID, bank proof. Tax/authorization documents are accepted when applicable. Required car documents: registration and insurance. Superseded, rejected or expired documents do not establish eligibility.
- Only active verified cars of approved companies with an active owner, current agreement and valid documents are bookable. Ownership is derived from the authenticated company, not supplied company_id.
- Admin issues a company commission offer. Owner explicitly accepts its current version. Accepting supersedes prior agreements transactionally; existing booking snapshots retain old rates and terms.
- Booking lifecycle: pending → awaiting_payment → confirmed → active → completed. Rejected/cancelled/expired/no_show transitions are guarded. Company approval precedes payment; only the verified payment service may confirm.
- UTC database timestamps; Asia/Amman display/input. Documents must cover the local calendar date at rental end. Days = ceiling(seconds / 86400), minimum 1; maximum rental interval 365 days.
- Holds: 60-minute response window, 30-minute payment window after approval. Scheduler expires stale records. Availability ignores expired temporary holds even if the scheduler is delayed.
- Vehicle preparation is 120 minutes. Completed late returns extend the preparation window from the actual return. Overdue active rentals conservatively block new bookings until returned.
- Prices use integer JOD fils, not floating point. Rental = daily × days; total = rental + mandatory fee. Basic insurance is included (insurance_amount = 0); insurance excess is separate liability information. The refundable security deposit is collected separately at pickup, excluded from Checkout, commission and payment refunds.
- Commission = agreed percentage of rental only, half-up to nearest fils. Fees are not commissionable. Academic checkout cap: 99,999.999 JOD, also enforced during booking creation.
- Cancellation: unpaid pending/awaiting free; >=48h full eligible refund; within 4h of confirmation and >24h before pickup full eligible refund; otherwise 24–48h fee 10%, <24h fee 25%. Company/admin cancellation fee 0. No-show fee one daily rental amount. Basis is total paid rental+mandatory fee, excluding separately collected deposit; rates are snapshotted at booking creation.
- Cancellation/no-show/late verified payment reserve eligible refunds and enqueue processing after commit. Pending/processing/completed reservations all consume refundable balance. Failed refunds require review. Initiation target within 3 business days is an operational target, not bank receipt guarantee. Run the queue worker.
- Finance summaries use completed rentals with verified paid_at, subtract completed refunds, and reverse commission proportionally. They are accounting summaries, not payouts or Stripe settlement reconciliation.
- Inspections allow one pickup and one return. Uploaded evidence is private and SHA-256 hashed. Once either participant confirms, edits/uploads are refused. Both confirmations produce confirmed status. A dispute preserves evidence; admin adds review notes without automatically imposing liability.
- One published review per completed, customer-owned booking. No fabricated public reviews.
- Smart Finder is explicitly rules-based: eligibility first, budget/seating filters, then trip-purpose category preference with displayed reasons. No paid AI calls.

These are provisional academic policies, not verified commercial/legal advice.

## Maintenance changes (provisional academic rules)

- The previous verified document remains current during renewal; only a verified replacement supersedes it. New pending submissions may replace older pending submissions. Future issue dates do not qualify.
- Earliest pickup must leave the 60+30 minute decision/payment window; approval requires the rental company owner and enough time for payment. Pickup and return require a confirmed inspection with evidence, or a documented admin review of disputed evidence. No-show has a configurable 30-minute grace period (new proposed default).
- Search, detail and booking preserve the same Asia/Amman datetime; date-only legacy links normalize to 10:00. Booking totals are calculated server-side, and the browser submits its accepted quote for mismatch rejection.
- Car identity changes invalidate old documents and are blocked while live rentals exist. Archival stops new listings without deleting the active rental record; review existing archived/suspended-owner workflows before commercial launch.
- Tax/authorization documents remain conditional. Applicability and legally binding commercial rules are not established by this academic implementation.
