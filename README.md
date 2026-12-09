<div align="center">

<img src="public/img/logo.png" alt="Lilians POS Logo" width="84" />

# Lilians POS

Point of Sale, live inventory, supplier purchasing, and daily net-income reporting in one Laravel workspace.

![Status](https://img.shields.io/badge/status-v1.0-059669?style=flat-square)
![PHP](https://img.shields.io/badge/PHP-%5E8.3-777BB4?style=flat-square&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![Database](https://img.shields.io/badge/SQLite%20%7C%20MySQL-003B57?style=flat-square&logo=sqlite&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-64748b?style=flat-square)

</div>

---

## Contents

- [Purpose](#purpose)
- [Goal](#goal)
- [What's in the app](#whats-in-the-app)
- [How it works](#how-it-works)
- [Requirements](#requirements)
- [Run the project](#run-the-project)
- [Connect Database & Authentication](#connect-database--authentication)
- [Contributing & Deploy](#contributing--deploy)
- [Repository layout](#repository-layout)
- [Brand](#brand)

---

## Purpose

Small retail teams often juggle disconnected spreadsheets for stock, manual calculators at checkout, and separate logs for supplier restocks and store expenses — causing inventory drift and slow end-of-day reconciliation. **Lilians POS** consolidates the register, catalog, purchasing, expenses, and net-income reporting in a single transactional web application.

### Who it's for
- **Small-Scale Retail Businesses:** Built for neighborhood mini-marts, convenience stores, boutiques, specialty counters, and growing local shops transitioning from manual logbooks or spreadsheets to a reliable counter POS.
- **Store Administrators (`role = 1`):** Manage product catalogs, suppliers, members, restock purchases, operating expenses, staff accounts, store branding, and financial reports.
- **Cashiers (`role = 2`):** Run fast checkout at the POS register, apply member discounts, print/reprint receipts, and review their own shift totals.

### What makes it different
1. **Atomic stock & server-side checkout math:** Sales and purchases run inside `DB::transaction()` with row-level `lockForUpdate()`, stock sufficiency checks, and server-recomputed totals to prevent overselling, double submission, and price tampering.
2. **Modern split-screen POS register without heavy SPA complexity:** Live barcode scan + instant search, category filter pills, clickable product tiles with cart badges, inline quantity steppers, quick cash tender chips, and keyboard shortcuts (`F2`, `F4`, `F8`, `F9`) built on standard Laravel Blade and jQuery.
3. **Zero external service lock-in:** Runs out of the box with local SQLite (`database/database.sqlite`), built-in PDF invoicing (`barryvdh/laravel-dompdf`), barcode/QR generation (`milon/barcode`), and role-locked staff auth (public registration disabled).

---

## Goal

**Current stage:** `Version 1 (v1.0)` — Local / On-Premise Release

| Objective | Success Signal (Implemented in v1.0) |
| :--- | :--- |
| Accurate inventory across checkout & restocks | Zero negative-stock sales; atomic `DB::transaction()` + `lockForUpdate()` stock updates on completed and deleted orders |
| Fast cashier checkout workflow | Live barcode scan or 1-tap catalog tiles, keyboard shortcuts (`F2`/`F4`/`F8`/`F9`), and instant Peso (`₱`) change calculation |
| Daily financial visibility | Real-time net income (`Sales - Purchases - Expenses`), low-stock alerts (`<= 5` units), and 1-click PDF/thermal receipt output |

---

## What's in the app

- **Split-Screen POS Register (`/pos`):** Live product catalog with category filter pills, barcode/text search, stock status pills, cart quantity badges, member discount attachment, quick cash tender (`Exact`, `+$10`..`+$100`), keyboard shortcuts, draft cancellation, and thermal receipt or PDF invoice printing.
- **Role-Based Dashboards (`/dashboard`):** Admin dashboard with KPI cards, daily net-income chart, low-stock alerts (`<= 5` units), and recent sales with 1-click reprint; Cashier workspace with today's sales count/revenue and personal recent sales.
- **Catalog & Printing (`/categories`, `/products`, `/members`, `/suppliers`):** Full server-side DataTables CRUD with inline 422 validation, bulk product deletion with transaction-history protection, Code 39 barcode sheet PDFs, and QR-coded membership card PDFs.
- **Purchasing & Expenses (`/purchases`, `/purchase-details`, `/expenses`):** Supplier-linked draft purchase entry that increments stock on completion (and reverses stock on deletion), plus operating expense tracking.
- **Sales History & Income Reports (`/sales`, `/reports`):** Completed sales log with line-item detail modal and role-authorized receipt reprinting; grouped-query income reports with period presets (`Today`, `Last 7 Days`, `This Month`, `Last Month`) and PDF export.
- **Staff & Store Settings (`/users`, `/profile`, `/settings`):** Admin-provisioned cashier accounts, self-service profile & password updates, validated image uploads (logo, member card template, avatar), default member discount, and receipt format selection.

---

## How it works

Browser requests pass through Laravel 13's `web` middleware, Fortify session authentication, and the custom `CheckRole` middleware (`role:1` for Admin, `role:1,2` for Admin + Cashier). Controllers validate inputs, execute multi-step stock and order mutations inside database transactions against SQLite (or MySQL/MariaDB/PostgreSQL), and render Blade views, Yajra DataTables JSON, or DomPDF/barcode PDF streams.

```mermaid
flowchart LR
    A["Browser (Admin / Cashier)"] --> B["Laravel 13 App (Routes + Fortify + CheckRole)"]
    B --> C["Controllers & Eloquent Models"]
    C --> D[("SQLite / MySQL Database")]
    C --> E["DomPDF & Milon Barcode (PDF / QR / C39)"]
    C --> F["Local Disk (public/img Uploads)"]
```

---

## Requirements

### Local runtime requirements

| Tool | Version | Purpose |
| :--- | :--- | :--- |
| PHP | `^8.3` | Laravel 13 runtime (`pdo_sqlite` / `pdo_mysql`, `gd` for barcode/PDF images) |
| Composer | `2.x` | PHP dependency management and `setup` / `dev` / `test` scripts |
| Node.js & npm | `18+` / `20+` | Vite asset tooling (`vite ^7.0.0`, `tailwindcss ^4.1.11`) |
| SQLite | Built-in | Default local database (`database/database.sqlite`) |

### Deployment requirements

| Requirement | Notes |
| :--- | :--- |
| Web server + PHP-FPM | Nginx or Apache pointing document root to `public/` |
| Persistent database | SQLite (single-node) or MySQL / MariaDB / PostgreSQL via `config/database.php` |
| Writable storage & `public/img` | Needed for sessions, caches, logs, and uploaded logos/avatars |
| Hosting / CI target | Not applicable (designed to run locally / on-premise on a store counter PC or LAN) |

### Main packages

| Package | Version (`composer.json` / `package.json`) | Role |
| :--- | :--- | :--- |
| `laravel/framework` | `^13.0` | Core MVC framework, routing, Eloquent ORM, migrations |
| `laravel/fortify` & `laravel/jetstream` | `^1.45` / `^5.5` | Session authentication, password reset, 2FA scaffolding |
| `yajra/laravel-datatables-oracle` | `^13.3` | Server-side DataTables pagination, search, and JSON responses |
| `barryvdh/laravel-dompdf` | `^3.1` | PDF invoices, income reports, barcode sheets, and member cards |
| `milon/barcode` | `^13.6` | Code 39 product barcodes and QR codes for membership cards |
| `vite` & `@tailwindcss/vite` | `^7.0.0` / `^4.1.11` | Frontend bundler (`vite.config.js`) |

---

## Run the project

### Quickstart

```bash
git clone https://github.com/Mirposhka/Lilians-POS.git
cd Lilians-POS

composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed

npm install
npm run build
php artisan serve
```

Then open `http://127.0.0.1:8000/login` and sign in with a seeded account:
- **Admin:** `admin@pos.com` / `admin123`
- **Cashier:** `cashier@pos.com` / `cashier123`

### Commands

| Command | What it does |
| :--- | :--- |
| `composer run setup` | Installs PHP + npm deps, creates `.env`, generates key, runs migrations, builds assets |
| `composer run dev` | Runs `php artisan serve`, queue listener, `pail` logs, and `npm run dev` concurrently |
| `php artisan migrate:fresh --seed` | Rebuilds all 17 tables and seeds default store settings + Admin/Cashier accounts |
| `php artisan test` | Clears config cache and runs PHPUnit feature & unit test suites (`tests/`) |
| `npm run dev` / `npm run build` | Starts Vite dev server or builds production assets |

### Environment variables

Defined in [`.env.example`](.env.example):

| Variable | Default / Example | Where to get it |
| :--- | :--- | :--- |
| `APP_NAME` | `Laravel` | Display fallback name (store name is managed in `settings` table) |
| `APP_ENV` | `local` | Set to `production` when deployed |
| `APP_KEY` | *(empty)* | Generated locally via `php artisan key:generate` |
| `APP_DEBUG` | `true` | Set to `false` in production |
| `APP_URL` | `http://localhost` | Your local or production base URL |
| `DB_CONNECTION` | `sqlite` | `sqlite` (default file `database/database.sqlite`), `mysql`, `mariadb`, or `pgsql` |
| `DB_HOST` / `DB_PORT` / `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | *(only if not SQLite)* | Provided by your database server or hosting provider |
| `SESSION_DRIVER` | `database` | Uses the `sessions` table (migrated automatically) |
| `MAIL_MAILER` / `MAIL_HOST` / `MAIL_PORT` / `MAIL_USERNAME` / `MAIL_PASSWORD` | `smtp` / `mailhog` | SMTP credentials from your mail provider (needed for password reset emails) |

---

## Connect Database & Authentication

1. **Choose your database driver** in `.env`:
   - For **SQLite** (default), ensure `database/database.sqlite` exists (`touch database/database.sqlite` or `New-Item database/database.sqlite` on Windows) and keep `DB_CONNECTION=sqlite`.
   - For **MySQL / PostgreSQL**, set `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`.
2. **Run migrations and seeders:**
   ```bash
   php artisan migrate:fresh --seed
   ```
3. **Provision staff accounts:**
   - Public self-registration (`/register`) is intentionally disabled in `config/fortify.php`.
   - Sign in as Admin (`admin@pos.com`), change the default password under **My Profile** (`/profile`), and create Cashier accounts under **Users** (`/users`).
4. **Configure store settings:**
   - Visit **Settings** (`/settings`) to upload your store logo, membership card background, default member discount percentage, and receipt format (`Thermal Receipt` or `PDF Invoice`).

---

## Contributing & Deploy

Active remote branches detected in git: `development` (working branch) and `main` (release branch). No external hosting or automated CI/CD pipeline is configured — releases are verified locally and run on-premise.

```mermaid
flowchart LR
    A["Feature Branch (from development)"] --> B["Pull Request -> development"]
    B --> C["Local Verification (PHPUnit + Blade Cache)"]
    C --> D["Merge -> main"]
    D --> E["Local / On-Premise Release"]
```

### How to contribute
1. Branch off `development`: `git checkout development && git checkout -b feat/your-change`.
2. Keep changes focused and English-only across files, migrations, models, controllers, routes, and views.
3. Add or update feature tests in `tests/Feature/PosWorkflowTest.php` for workflow, validation, or role changes.
4. Run verification before opening a PR:
   ```bash
   php artisan view:cache && php artisan view:clear
   php artisan test
   ```
5. Open a pull request targeting `development`.

---

## Repository layout

```text
Lilians-POS/
├── app/
│   ├── Actions/                  # Fortify & Jetstream actions
│   ├── Http/
│   │   ├── Controllers/          # Dashboard, Category, Product, Member, Supplier,
│   │   │                         # Expense, Purchase(Detail), Sale(Detail), Report, Setting, User
│   │   ├── Helpers/helpers.php   # format_currency, number_to_words, format_date, pad_zero
│   │   └── Middleware/CheckRole.php
│   ├── Models/                   # Eloquent models with explicit $fillable & relations
│   └── Providers/                # App, Fortify, Jetstream service providers
├── bootstrap/app.php             # Routing, middleware aliases ('role'), auth redirects
├── config/                       # Laravel, Fortify, Jetstream, Barcode, Database configs
├── database/
│   ├── migrations/               # 17 clean English schema migrations
│   └── seeders/                  # DatabaseSeeder, SettingSeeder, UserSeeder
├── public/
│   ├── AdminLTE-2/               # Base Bootstrap 3 / AdminLTE 2 / DataTables / Chart.js assets
│   ├── css/                      # pos-theme.css (app shell + POS register), pos-auth.css (login)
│   ├── img/                      # logo.png, member.png, user.png (+ uploaded assets)
│   └── js/                       # pos-crud.js (shared modal CRUD, confirm, alerts), validator.min.js
├── resources/
│   └── views/                    # auth, layouts, admin, cashier, categories, products,
│                                 # members, suppliers, expenses, purchases, purchase_details,
│                                 # sales, sale_details, reports, users, settings
├── routes/web.php                # Authenticated & role-scoped POS routes
└── tests/Feature/PosWorkflowTest.php
```

---

## Brand

### Color palette

Defined in [`public/css/pos-theme.css`](public/css/pos-theme.css) and [`public/css/pos-auth.css`](public/css/pos-auth.css):

| Token | Hex | Usage |
| :--- | :--- | :--- |
| Primary Accent | `#059669` | Primary buttons, active navigation bar, cart badges, focus rings |
| Accent Hover / Dark | `#047857` | Button hover states, links |
| Sidebar / Primary Ink | `#0f172a` | Sidebar surface, headings, primary text |
| App Canvas | `#f1f5f9` | Main workspace background (`#f6f7f8` on sign-in) |
| Surface | `#ffffff` | Cards, tables, modals, top header |
| Border | `#e2e8f0` | Hairline borders and dividers |
| Info / Warning / Danger | `#0284c7` / `#d97706` / `#dc2626` | Semantic KPI accents, low-stock & destructive states |

### Brand assets

| Asset | Path | Purpose |
| :--- | :--- | :--- |
| Store Logo (PNG / SVG) | [`public/img/logo.png`](public/img/logo.png) / [`public/img/logo.svg`](public/img/logo.svg) | Sidebar brand mark, login header, PDF invoices, member cards |
| Favicon (SVG / ICO) | [`public/favicon.svg`](public/favicon.svg) / [`public/favicon.ico`](public/favicon.ico) | Browser tab icons (scalable SVG + 16×16 / 32×32 ICO fallback) |
| Member Card Template | [`public/img/member.png`](public/img/member.png) | Background artwork for printed membership cards |
| Default User Avatar | [`public/img/user.png`](public/img/user.png) | Fallback profile image for Admin and Cashier accounts |

---

<div align="center">
  <sub>Built with Laravel 13 &middot; Lilians POS</sub>
</div>
