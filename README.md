<div align="center">

# YALLA CAR

### Search. Book. Drive. Trust.

**A full-stack, multi-vendor car rental marketplace for Jordan.**

[![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com/)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MariaDB](https://img.shields.io/badge/MariaDB-Database-003545?style=for-the-badge&logo=mariadb&logoColor=white)](https://mariadb.org/)
[![JavaScript](https://img.shields.io/badge/JavaScript-ES6%2B-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)](https://developer.mozilla.org/en-US/docs/Web/JavaScript)
[![Stripe](https://img.shields.io/badge/Stripe-Test_Mode-635BFF?style=for-the-badge&logo=stripe&logoColor=white)](https://stripe.com/)

[Overview](#overview) · [Features](#core-features) · [Architecture](#system-architecture) · [Installation](#getting-started) · [API](#rest-api) · [Documentation](#documentation)

**Individual Masterpiece Project · Orange Coding Academy · 2026**

</div>

---

## Overview

**YALLA CAR** brings customers and car rental companies together through a single digital marketplace. Rather than contacting rental offices individually, customers can explore available vehicles, compare options, request reservations, and manage the rental journey from one platform.

For rental companies, it provides a dedicated workspace for fleet operations, document submissions, booking decisions, and rental management. Administrators oversee marketplace integrity through verification workflows, access controls, and operational records.

This individual full-stack project demonstrates the implementation of interconnected business workflows, relational data modeling, server-side authorization, transactional booking logic, and payment integration within a Laravel application.

> **Release scope:** This README describes the original full-stack academic implementation and its maintenance candidate, not the separate redesign/rebuild. The application is intended for demonstration and evaluation; commercial production readiness has not been established.

## Core Features

### Customer Experience

- Responsive vehicle marketplace with search, filters, sorting, and comparison.
- Date-based availability and server-calculated rental quotations.
- Account management, booking requests, and reservation history.
- Stripe Checkout integration in test mode.
- Digital rental passport for pickup and return inspections.
- Reviews tied to completed rentals.
- Arabic and English interface preferences, RTL/LTR layouts, and theme controls.

### Rental Company Workspace

- Company registration and document submission for administrator verification.
- Commission agreement review and acceptance.
- Fleet management, vehicle images, specifications, and availability blocks.
- Booking approval and rejection workflows.
- Rental lifecycle management and inspection evidence.
- Financial summaries based on eligible completed rentals.

### Administration

- Database-backed dashboard and marketplace oversight.
- Management and archival of users, companies, and vehicles.
- Company and vehicle document review.
- Commission offers and controlled bank information review.
- Booking and payment monitoring, refund requests, and inspection dispute review.
- Operational activity logs and audit trails.

## Technology Stack

| Layer | Technologies |
| :--- | :--- |
| Frontend | Blade, HTML5, CSS3, Vanilla JavaScript, Fetch API |
| Backend | PHP 8.2+, Laravel 12, MVC, Service Layer |
| Database | MariaDB / MySQL, Eloquent ORM, Migrations, Seeders |
| Authentication | Laravel Session Authentication, Laravel Sanctum |
| Authorization | Role-Based Access Control, Policies, Ownership Checks |
| API | Versioned REST API, JSON, Postman |
| Payments | Stripe PHP SDK, Checkout, Webhooks, Refunds (Test Mode) |
| Background Processing | Laravel Queues, Jobs, Scheduler |
| Build & Testing | Vite, npm, PHPUnit, Laravel Feature Tests |
| Version Control | Git, GitHub |

## System Architecture

The project uses a Laravel monolith with server-rendered Blade views and JavaScript-driven interactions. Core business rules are handled on the server, with a relational database preserving durable application state.

```mermaid
flowchart TD
    C[Customer] --> UI[Responsive Blade Interface]
    CO[Rental Company] --> UI
    A[Administrator] --> UI
    UI --> WEB[Web Routes and Session Auth]
    UI --> API[REST API v1]
    API --> AUTH[Sanctum and Authorization]
    WEB --> CTRL[Controllers]
    AUTH --> CTRL
    CTRL --> S[Business Services]
    S --> DB[(MariaDB / MySQL)]
    S --> PAY[Stripe Test Gateway]
    PAY --> WH[Signed Webhook Endpoint]
    WH --> S
    S --> Q[Queue and Scheduler]
    Q --> DB
```

### Engineering Highlights

| Area | Implementation |
| :--- | :--- |
| Reservation integrity | Database transactions, vehicle-level row locking, availability validation, and status histories |
| Pricing | Server-side quotations, integer-based monetary arithmetic, and durable pricing snapshots |
| Authentication | Browser sessions and expiring Sanctum API tokens with revocation |
| Authorization | Role checks, policies, and resource ownership restrictions |
| Payment reliability | Persistent payment attempts, idempotency keys, verified events, and refund limits |
| Data protection | Private document storage, controlled downloads, encrypted sensitive attributes, and restricted API serialization |
| Background work | Reservation expiry, document reminders, and queued refund processing |
| Traceability | Booking history, operational audit events, and development notifications |

## Rental Lifecycle

```mermaid
flowchart LR
    S[Search and compare] --> R[Request booking]
    R --> D{Company decision}
    D -->|Reject| X[Rejected]
    D -->|Approve| P[Payment quote and checkout]
    P --> W[Verify Stripe test event]
    W --> B[Confirmed reservation]
    B --> I[Pickup inspection]
    I --> T[Rental in progress]
    T --> E[Return inspection]
    E --> F[Complete rental]
    F --> V[Customer review]
```

A booking request is not automatically confirmed. Approval and payment are separate steps; the server rechecks eligibility and availability throughout the workflow. A browser redirect alone cannot establish payment success. Cancellation, expiration, disputes, and refunds follow their dedicated server-side workflows.

## Getting Started

### Prerequisites

- PHP 8.2 or later with the required Laravel and database extensions
- Composer
- Node.js and npm
- MariaDB or MySQL
- Git
- XAMPP is optional for Windows-based local development

### 1. Clone and install dependencies

```bash
git clone https://github.com/Naser-devops/yalla-car.git
cd yalla-car
composer install
npm ci
```

### 2. Configure a new environment

Create an empty database named `yalla_car` using your database administration tool. Copy the example environment file **only for a new installation**.

```bash
cp .env.example .env
```

On Windows PowerShell, use `Copy-Item .env.example .env` instead.

Update the database settings in `.env` to match your local environment:

```dotenv
APP_URL=http://localhost:8000
APP_DEBUG=false
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=yalla_car
DB_USERNAME=root
DB_PASSWORD=
SESSION_DRIVER=database
QUEUE_CONNECTION=database
```

The database credentials above are a local XAMPP example; replace them with your own values.

### 3. Initialize the application

```bash
php artisan key:generate
php artisan migrate
php artisan storage:link
php artisan db:seed --class=MarketplaceDemoSeeder
npm run build
```

**Existing installation:** Do not overwrite `.env`, regenerate `APP_KEY`, or reset the database. Back up your data and private uploads before updating. See [maintenance and startup instructions](docs/REPAIR_RELEASE.md).

### 4. Launch the application

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

Open **http://localhost:8000** in your browser.

For booking expiry and queued operations, start the following in two additional terminals:

```bash
php artisan queue:work --tries=5
```

```bash
php artisan schedule:work
```

For frontend development, `npm run dev` can be used in a separate terminal instead of relying solely on compiled assets.

## Demo Access

Run `MarketplaceDemoSeeder` as described above to populate synthetic demonstration data.

| Role | Email | Demo Password |
| :--- | :--- | :--- |
| Administrator | `admin@yalla.test` | `YallaDemo!2026` |
| Rental Company | `company@yalla.test` | `YallaDemo!2026` |
| Customer | `customer@yalla.test` | `YallaDemo!2026` |

Administrator login: `/admin/login`.

**These are public, synthetic local-only credentials.** Never seed them into an internet-accessible or production environment. The seeder does not replace existing account passwords.

## REST API

The application includes a versioned JSON API for its authenticated workflows.

**Local base URL:** `http://localhost:8000/api/v1`

| Method | Endpoint | Purpose |
| :--- | :--- | :--- |
| `POST` | `/tokens` | Issue an API token |
| `GET` | `/me` | Retrieve authenticated user information |
| `DELETE` | `/tokens` | Revoke the current API token |
| `GET` | `/company/cars` | List company vehicles |
| `POST` | `/company/cars` | Register a vehicle |
| `GET` | `/bookings` | Retrieve permitted bookings |
| `POST` | `/bookings` | Request a reservation |
| `PATCH` | `/bookings/{booking}/status` | Request an authorized status transition |
| `GET` | `/bookings/{booking}/payment-quote` | Retrieve the payment quote |
| `POST` | `/bookings/{booking}/checkout` | Create a Stripe Checkout session |
| `POST` | `/stripe/webhook` | Process verified provider events |
| `POST` | `/payments/{payment}/refunds` | Request an authorized refund |
| `POST` | `/bookings/{booking}/review` | Submit an eligible rental review |

Use `Accept: application/json` for API requests. External protected requests use a Sanctum bearer token; the Blade application uses session authentication and CSRF protection. Every protected action remains subject to role and ownership authorization.

See the [complete API reference](docs/API.md) and the Postman assets in the [documentation directory](docs/).

## Payments & Security

The payment module integrates the official Stripe SDK through a gateway abstraction. It includes Checkout session creation, webhook signature verification, duplicate-event handling, amount reconciliation, and refund workflows.

- The internal marketplace ledger uses JOD; the documented test configuration uses explicitly disclosed USD presentment for Stripe.
- A valid signed provider event, rather than a success-page visit, determines payment confirmation.
- Test keys and the webhook signing secret must be supplied privately to exercise the external integration.
- No live charges, actual payouts, or commercial Stripe Connect onboarding are claimed.

Security controls include server-side validation, CSRF protection, hashed passwords, rate limiting, role-based access, private file authorization, and encrypted sensitive database attributes. Never commit `.env`, real credentials, private customer documents, or uploaded identity information.

See [Stripe integration](docs/STRIPE_INTEGRATION.md) and [security controls](docs/SECURITY.md) for configuration and review boundaries.

## Testing & Quality Assurance

The repository includes automated tests and dedicated checks for concurrency and migration portability.

```bash
php artisan test:prepare-database
php artisan test
php tests/concurrency.php
php tests/migration-portability.php
npm run build
```

Database verification must use the isolated `yalla_car_test` database. Do not run destructive migration or reset commands against an existing development or production database.

The original implementation handover records **37 tests and 192 assertions**, along with concurrency and migration checks. These are historical baseline results, not a fresh test run of the repaired release. Maintenance verification included syntax checks, Blade compilation, and selected smoke checks; full database regression, browser acceptance, Vite build, and external Stripe verification must be repeated in a suitable environment.

See [testing documentation](docs/TESTING.md) and [maintenance release notes](docs/MAINTENANCE_RELEASE.md) for the detailed evidence and remaining acceptance gates.

## Project Structure

```text
yalla-car/
├── app/                 # Application logic, models, controllers, services
├── bootstrap/           # Application bootstrap
├── config/              # Framework and integration configuration
├── database/            # Migrations, factories and seeders
├── docs/                # Architecture, API, database and handover documents
├── public/              # Public web entry point and assets
├── resources/           # Blade views, JavaScript and styles
├── routes/              # Web and API routes
├── scripts/             # Project support scripts
├── storage/             # Application storage
├── tests/               # Automated tests and independent verification scripts
├── .env.example         # Environment configuration template
├── composer.json        # PHP dependencies
└── package.json         # Frontend tooling and dependencies
```

## Documentation

| Resource | Description |
| :--- | :--- |
| [Architecture](docs/ARCHITECTURE.md) | Application structure and design decisions |
| [Request Lifecycle](docs/REQUEST_LIFECYCLE.md) | How requests move through application layers |
| [API Reference](docs/API.md) | Endpoints, authentication, and response conventions |
| [Database](docs/DATABASE.md) | Relational schema and database design |
| [Relationships & ERD](docs/RELATIONSHIPS.md) | Entity relationships |
| [Business Rules](docs/BUSINESS_RULES.md) | Marketplace workflows and constraints |
| [Security](docs/SECURITY.md) | Protection mechanisms and review boundaries |
| [Stripe Integration](docs/STRIPE_INTEGRATION.md) | Payment configuration and verification scope |
| [Testing](docs/TESTING.md) | Verification commands and evidence |
| [Final Handover](docs/FINAL_HANDOVER.md) | Original implementation summary |
| [Maintenance Release](docs/MAINTENANCE_RELEASE.md) | Latest documented repair scope and acceptance gates |
| [Startup & Repair](docs/REPAIR_RELEASE.md) | Existing-installation guidance |

## Deployment

Serve Laravel from the `public/` directory over HTTPS. Configure an isolated MySQL or MariaDB database, a unique application key, writable storage, and secure session cookies through host environment variables. The migration suite uses database constraints that require MySQL or MariaDB. A PHP host is required for the application and API. GitHub Pages can host static documentation.

Build the Vite assets with `npm ci` and `npm run build`, then install Composer production dependencies and run `php artisan migrate --force` against the isolated demo database. Configure the queue worker if you enable asynchronous mail and notifications. Use test-mode Stripe keys and the test webhook signing secret on the server.

The included demo seeders are restricted to a local environment and contain known test credentials. Keep those accounts private. For a public evaluation, generate dedicated low-privilege demo accounts in the isolated database, use synthetic rentals and documents, and keep admin, company onboarding records, and storage private. Check login, vehicle search, booking, authorization and Stripe test checkout on the HTTPS URL before listing it.

## Project Status

YALLA CAR is an individual academic full-stack portfolio project developed as a Masterpiece at Orange Coding Academy. Its published implementation demonstrates the marketplace's principal workflows. External payment acceptance, complete localization and browser QA, scalability testing, and production security review remain release prerequisites. A public production deployment is not claimed here.

## Developer

**Naser Bader** — Full-Stack Developer

Individual Masterpiece Project · Orange Coding Academy · Amman, Jordan

[![GitHub](https://img.shields.io/badge/GitHub-Naser--devops-181717?style=for-the-badge&logo=github&logoColor=white)](https://github.com/Naser-devops)
[![LinkedIn](https://img.shields.io/badge/LinkedIn-Naser_Bader-0A66C2?style=for-the-badge&logo=linkedin&logoColor=white)](https://www.linkedin.com/in/naser-cloud/)

---

<div align="center">

**YALLA CAR**

*Connecting drivers and rental businesses through thoughtful software engineering.*

</div>
