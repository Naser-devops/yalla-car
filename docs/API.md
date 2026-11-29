# API

Base: http://localhost:8000/api/v1. JSON requests use Accept: application/json. Browser requests use session cookies and CSRF; external Postman requests use an eight-hour Sanctum bearer token from POST /tokens. DELETE /tokens revokes only the current bearer token; DELETE /tokens/all revokes all API tokens. Web logout ends the current session. Login/logout/registration/password reset are web session routes. No business token is stored in LocalStorage.

Responses: 200 read/update, 201 create, 204 archive/revoke, 401 unauthenticated, 403 unauthorized, 419 CSRF, 422 validation/state conflict, 429 rate limit, 503 missing Stripe configuration. Paginated Resource responses provide data, links, meta.

- GET|HEAD /api/v1/admin/banks — App\Http\Controllers\BankReviewController@index
- PATCH /api/v1/admin/banks/{bank} — App\Http\Controllers\BankReviewController@update
- PATCH /api/v1/admin/companies/{company}/agreement-offer — App\Http\Controllers\AgreementOfferController@update
- GET|HEAD /api/v1/admin/dashboard — App\Http\Controllers\AdminController@dashboard
- GET|HEAD /api/v1/admin/{kind} — App\Http\Controllers\AdminController@index
- POST /api/v1/admin/{kind} — App\Http\Controllers\AdminController@store
- GET|HEAD /api/v1/admin/{kind}/{id} — App\Http\Controllers\AdminController@show
- PATCH /api/v1/admin/{kind}/{id} — App\Http\Controllers\AdminController@update
- DELETE /api/v1/admin/{kind}/{id} — App\Http\Controllers\AdminController@destroy
- GET|HEAD /api/v1/bookings — App\Http\Controllers\RentalController@index
- POST /api/v1/bookings — App\Http\Controllers\RentalController@store
- POST /api/v1/bookings/{booking}/checkout — App\Http\Controllers\StripeController@checkout
- POST /api/v1/bookings/{booking}/inspections — App\Http\Controllers\PassportController@save
- GET|HEAD /api/v1/bookings/{booking}/payment-quote — App\Http\Controllers\StripeController@quote
- POST /api/v1/bookings/{booking}/review — App\Http\Controllers\PassportController@reviewBooking
- PATCH /api/v1/bookings/{booking}/status — App\Http\Controllers\RentalController@transition
- POST /api/v1/company/agreement — App\Http\Controllers\CompanyWorkspaceController@agreement
- PUT /api/v1/company/bank — App\Http\Controllers\CompanyWorkspaceController@bank
- GET|HEAD /api/v1/company/cars — App\Http\Controllers\CompanyWorkspaceController@cars
- POST /api/v1/company/cars — App\Http\Controllers\CompanyWorkspaceController@saveCar
- PATCH /api/v1/company/cars/{car} — App\Http\Controllers\CompanyWorkspaceController@saveCar
- POST /api/v1/company/cars/{car}/blocks — App\Http\Controllers\CompanyWorkspaceController@block
- GET|HEAD /api/v1/company/cars/{car}/blocks — App\Http\Controllers\CompanyWorkspaceController@blocks
- DELETE /api/v1/company/cars/{car}/blocks/{block} — App\Http\Controllers\CompanyWorkspaceController@removeBlock
- POST /api/v1/company/cars/{car}/images — App\Http\Controllers\CompanyWorkspaceController@image
- GET|HEAD /api/v1/company/profile — App\Http\Controllers\CompanyWorkspaceController@profile
- PATCH /api/v1/company/profile — App\Http\Controllers\CompanyWorkspaceController@update
- PATCH /api/v1/documents/{kind}/{id} — App\Http\Controllers\DocumentController@review
- GET|HEAD /api/v1/documents/{kind}/{id}/file — App\Http\Controllers\DocumentController@download
- GET|HEAD /api/v1/earnings — App\Http\Controllers\AccountController@earnings
- GET|HEAD /api/v1/evidence/{image} — App\Http\Controllers\PassportController@download
- POST /api/v1/inspections/{inspection}/confirm — App\Http\Controllers\PassportController@confirm
- POST /api/v1/inspections/{inspection}/images — App\Http\Controllers\PassportController@image
- POST /api/v1/inspections/{inspection}/review — App\Http\Controllers\PassportController@review
- GET|HEAD /api/v1/me — Closure
- POST /api/v1/payments/{payment}/refunds — App\Http\Controllers\StripeController@refund
- POST /api/v1/profile — App\Http\Controllers\AccountController@update
- POST /api/v1/stripe/webhook — App\Http\Controllers\StripeController@webhook
- POST /api/v1/tokens — App\Http\Controllers\AuthController@token
- DELETE /api/v1/tokens — App\Http\Controllers\AuthController@revoke
- DELETE /api/v1/tokens/all — App\Http\Controllers\AuthController@revokeAll
- GET /cars/{car}/quote?pickup=YYYY-MM-DDTHH:mm&return=YYYY-MM-DDTHH:mm — server rental quote and eligibility
- GET /api/v1/evidence/{image}/preview — authorized image response
- GET|HEAD /api/v1/{kind}/{id}/documents — App\Http\Controllers\DocumentController@index
- POST /api/v1/{kind}/{id}/documents — App\Http\Controllers\DocumentController@store

Admin {kind}: users, companies, cars for mutation; bookings and payments are read-only generic resources. Booking status and refunds have dedicated workflow endpoints. List parameters: search, status, sort=id|created_at, direction=asc|desc, page, per_page (max 100). Internal financial fields cannot be edited through generic CRUD.

See importable Yalla-Car.postman_collection.json and Yalla-Car.postman_environment.json. Use synthetic accounts only. Token environment field is initially empty; enter a token locally. Raw signed Stripe requests should come from Stripe CLI or the automated tests, not a fabricated Postman success payload. Full generated route inventory: API_ROUTES.json.
