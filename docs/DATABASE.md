# Database

Actual audited engine: MariaDB 10.4.32; database yalla_car; 29 tables. Original 24 migrations were already applied. Two additive migrations add Stripe session/intent/quote tracking, refund charge units, webhook deduplication, and per-company commission offers. Existing financial columns and agreement accepted_at correction are preserved. The integrity migration's down method now selects MariaDB DROP CONSTRAINT or MySQL DROP CHECK. MariaDB rollback/reapply was tested in isolation; MySQL itself was not available for execution.

See [SCHEMA.json](SCHEMA.json) for every audited column, SQL type, nullability, default and key indicator. No row data or credentials are exported.

Tables:

- activity_logs (10 columns)
- bookings (44 columns)
- booking_inspections (17 columns)
- booking_status_histories (7 columns)
- cache (3 columns)
- cache_locks (3 columns)
- cars (26 columns)
- car_documents (16 columns)
- car_feature (2 columns)
- car_images (8 columns)
- car_unavailabilities (9 columns)
- companies (21 columns)
- company_agreements (11 columns)
- company_bank_accounts (11 columns)
- company_documents (16 columns)
- failed_jobs (7 columns)
- features (7 columns)
- inspection_images (9 columns)
- jobs (7 columns)
- job_batches (10 columns)
- migrations (3 columns)
- password_reset_tokens (3 columns)
- payments (22 columns)
- personal_access_tokens (10 columns)
- refunds (14 columns)
- reviews (7 columns)
- sessions (6 columns)
- stripe_webhook_events (3 columns)
- users (12 columns)

No migrate:fresh, db:wipe or development reset was used. Private files are in storage/app/private; public fleet images in storage/app/public via public/storage. APP_KEY is required to decrypt encrypted columns. Back up database, private files and encryption key separately before any future deployment.
