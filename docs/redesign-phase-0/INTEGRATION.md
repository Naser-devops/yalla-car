# Frontend integration preservation contract

Source baseline: 28 November 2026. `evidence/frontend-inventory.json` records all template fields, data attributes, includes and integration lines with source line numbers. `evidence/routes.json` is the runtime route inventory. These machine-readable inventories are authoritative supplements to this workflow map; dynamic Blade loops and JS-built controls must be preserved as well as literal HTML fields.

## Global contracts

- Retain `layouts.base`, Vite entry order, CSRF meta, `@csrf`, form actions/methods, validation summaries and route names. `api.js` sends `Accept: application/json`, `X-CSRF-TOKEN`, `credentials: same-origin`; serializes objects as JSON but leaves FormData multipart; handles 204, 401/419 and server validation errors. Do not intercept a form twice.
- Preserve `data-api-form`, `data-method`, `data-reload`, pending guards, disabled submit buttons, same-origin redirects and live status outputs. Keep array serialization for `features[]`, including an empty features list.
- `yallacar.language`, `yallacar.theme`, `window.YallaPreferences`, `window.YallaText`, `yalla:language`, `data-i18n`, `data-text-ar/en`, and public/assets/lang dictionaries coordinate translation. JS-generated bookings reload on language change. Do not replace translated containers in ways that remove event listeners or user input.
- Preserve native dialogs, Escape/focus return, password visibility, mobile navigation, gallery and FAQ interactions. Existing hooks include `data-dialog-open/close`, `data-gallery`, `data-password`, `data-menu-toggle`, `data-language-toggle`, `data-theme-toggle`, `data-range-output`.
- Respect existing roles, server-side visibility and availability. No new endpoints or client-side authorization substitutes. Do not attach route links to nonexistent pages.

## Marketplace

- Homepage data comes from `MarketplaceController::home`; available inventory is filtered server-side. Keep `$cars`, images and company identity. Never hardcode featured listings/reviews/counters.
- Search GET `/cars`: city, pickup, return, type, brand, max_price, seats, transmission, fuel_type, sort, features[], page. Smart Finder adds smart=1 and purpose; preserve date context and pagination. Existing sort values include price-asc, price-desc and server-recognized recommended. The Finder is rules-based.
- Details GET `/cars/details?car=…`: preserve query car, pickup, return, server `$available`, `$quote`, `$reviews` and `$features`. Keep back-navigation context and request-booking destination.
- Comparison is browser-local, up to three entries, under `yalla.compare.{city}.{pickup}.{return}` in sessionStorage. Preserve `[data-compare]`, its dataset including fees/excess/deposit/fuel/company, and `[data-comparison]`. Not a server favorites system.
- Rental GET `/cars/{car}/quote?pickup=…&return=…`: server quote remains authoritative. Preserve request-version race guard and `[data-price]`, `[data-price-summary]`, `[data-quote-status]`.

## Auth and contact

- POST `/login`: email/password. Customer/company tabs share the same backend authentication; role is not assigned from the tab.
- POST `/register`: name, email, phone, password, password_confirmation and existing checkbox behavior. Do not add client-assigned role/status.
- POST `/company/register`: company_name, registration_number, founded_year, declared_fleet_size, name, email, phone, city, address, password, password_confirmation, terms. Uploads occur after registration.
- POST `/logout`, `/forgot-password`, `/reset-password`, `/email/verification-notification`: retain existing fields/tokens, CSRF, throttling and redirects. Never simulate successful account changes in a redesign preview.
- POST `/contact`: name, email, subject, message. Keep real server validation/delivery feedback. Do not test by emailing the support destination during a visual audit.

## Customer and rental lifecycle

- POST `/booking` via `[data-booking-form]`: `_token`, car_id, accepted_total, driver_name, driver_phone, driver_license_number, start_at, end_at, terms. Driver email is displayed readonly and is not a new submitted field. Keep Asia/Amman UTC+03:00 labeling and server date/pricing rules.
- `rental.js`: GET `/api/v1/bookings?page=…`; creates booking cards and pagination inside `[data-bookings] [data-list]`. Existing role-specific actions PATCH `/api/v1/bookings/{id}/status` with status and reason. Preserve available transition rules and cancellation confirmation.
- Checkout: GET payment-quote, user confirmation, POST `/api/v1/bookings/{id}/checkout` with the returned quote. Keep amount_minor/currency agreement. Original rental value uses JOD precision; actual charge uses charge_currency/charge_amount_minor. Deposit is paid separately. Never treat `/payments/success` as proof of payment; signed webhook confirmation remains authoritative.
- Booking/payment/refund statuses must retain all raw values while using translated labels. Financial records display rental and charge amounts separately when currencies differ.
- Profile POST `/api/v1/profile`: name, email, phone. Preserve server behavior if email changes.
- Passport POST `/api/v1/bookings/{id}/inspections`: type, odometer_km, fuel_level, condition_notes, damage_description. Images use multipart image and angle. Confirm/dispute POST `/inspections/{id}/confirm` action; admin review POST `/inspections/{id}/review` review_notes. Preserve state/role locks and authorized preview/download URLs. Review POST `/bookings/{id}/review`: rating/comment, only when server permits.

## Company

- Dashboard profile PATCH `/api/v1/company/profile`: name,email,phone,city,address,description.
- Agreement POST `/api/v1/company/agreement`: offer_version, accepted. Keep version and actual offered rate. No auto-accept or fabricated signature.
- Bank PUT `/api/v1/company/bank`: bank_name, account_holder_name, iban; preserve reload and verification reset disclosure. Never imply payouts are executed.
- Fleet GET/POST `/api/v1/company/cars`; PATCH `/cars/{car}`. Preserve full vehicle fields: brand,model,year,registration_number,category,transmission,fuel_type,seats,daily_price,deposit_amount,insurance_description,insurance_excess,mandatory_fee,fuel_policy,pickup_city,pickup_location,description,status,features[]. Keep create/edit differences and persisted values.
- Availability GET/POST `/api/v1/company/cars/{car}/blocks`, DELETE `/blocks/{block}`. Preserve type,start_at,end_at,reason and existing UTC+03:00 serialization. Images POST `/cars/{car}/images` use FormData.
- Documents: GET/POST `/api/v1/{kind}/{id}/documents`, authorized download `/documents/{kind}/{id}/file`, admin PATCH document status/rejection_reason. Keep parent_id, kind, type, dates, file, multipart encoding, superseded/current distinction and review permission.
- Company bookings share `rental.js` workflow; inspections use the existing passport route. Earnings GET `/api/v1/earnings` retains basis and named financial measures.

## Admin

- `[data-admin-dashboard]`: GET `/api/v1/admin/dashboard`; preserve counts, paid_jod, recent_bookings and activities. `paid_jod` is gross captured, not platform revenue. Its scope differs from completed-rental earnings.
- `[data-admin-module]`: GET `/api/v1/admin/{kind}` with page,search,status,direction; POST/PATCH/DELETE only existing permitted entities. Preserve `fieldSets`, `options`, `statuses`, hidden owner/company associations, empty-password omission and archive confirmation. Booking/payment generic rows remain historical records, not generic editable financial objects.
- Agreement offer PATCH `/api/v1/admin/companies/{id}/agreement-offer`: commission_rate. Bank GET `/api/v1/admin/banks`, PATCH status. Keep explicit reviews and no invented approval automation.
- Refund POST `/api/v1/payments/{id}/refunds`: amount, reason, idempotency_key generated with secure-context crypto.randomUUID. Do not regenerate the key during a failed retry; preserve current success-only regeneration.
- Earnings returns gross_jod, refunded_jod, commission_jod, company_net_jod and basis. Basis: completed rentals with verified payments, proportional adjustment for completed refunds. These are neither all booking value nor payouts. Display their basis adjacent to figures. No trend chart without actual time-series data.

## Required regression gates after approval

1. Compare template names/actions/hooks/fields and frozen hashes with baseline; explicitly review intentional frontend changes.
2. Rerun 65-test suite and Vite build. Do not change backend tests merely to bless a redesigned UI.
3. On existing verified Sandbox fixtures: exercise search/date persistence, quote refresh, invalid/conflicting dates, pending/approved booking, payment currency disclosure, Sandbox checkout return and webhook-confirmed status. Mutating work needs a designated disposable test environment because current records are frozen.
4. Test profile/server errors, company edit/upload/block flows, agreement/version handling, admin review/dialog/archive and refund idempotency on those fixtures.
5. All six widths; Arabic/English, light/dark, reduced motion, 200% zoom, keyboard-only, long names/errors, empty/loading states and failed requests. Track no page overflow separately from intentional horizontal table scrolling.
6. Compare before/after screenshots with human visual review. Test Chromium, Firefox, WebKit and representative real mobile devices before final frontend acceptance.
