# K.M.S. Distributors — Distribution & Cash Form Management System

Laravel + Livewire web app that replaces the manual, spreadsheet-based cash-form
process for K.M.S. Distributors. Built to the spec in
[docs/Distribution_Cash_Form_System_Spec.md](docs/Distribution_Cash_Form_System_Spec.md).

## Stack

- **PHP 8.2**, **Laravel 12**
- **Livewire 3** + Blade + **Tailwind** (Breeze auth scaffold)
- **MySQL/MariaDB** (tests run against SQLite in-memory — see `phpunit.xml`)
- `spatie/laravel-permission` (roles), `maatwebsite/excel` (xlsx import/export),
  `barryvdh/laravel-dompdf` (PDF reports), `smalot/pdfparser` (PDF cash-form import)

> This machine runs PHP 8.3 as the default CLI; the project targets **PHP 8.2**
> via Homebrew. Prefix commands with the 8.2 binary on PATH:
> `export PATH="/opt/homebrew/opt/php@8.2/bin:$PATH"`

## Setup

```bash
export PATH="/opt/homebrew/opt/php@8.2/bin:$PATH"

# 1. Environment (skip if .env already exists)
cp .env.example .env
php artisan key:generate

# 2. Point .env at MySQL/MariaDB, then create the database
#    DB_CONNECTION=mysql / DB_HOST=127.0.0.1 / DB_PORT=3306
#    DB_DATABASE=kms_distribution / DB_USERNAME=root / DB_PASSWORD=
mysql -u root -e "CREATE DATABASE IF NOT EXISTS kms_distribution CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 3. Dependencies
composer install
npm install

# 4. Migrate + seed demo data (dealership, route, shops, users)
php artisan migrate:fresh --seed

# 5. Build assets
npm run build      # or: npm run dev, for a watching dev build

# 6. Run
php artisan serve
```

Open http://127.0.0.1:8000.

Company branding (logo/favicon) ships committed under `public/images/` — no
`storage:link` step is needed. Owner name/address/phones/email and the
fuzzy-match thresholds are configurable via `.env` (see `config/kms.php`) but
have sane defaults out of the box.

## Demo logins (password: `password`)

| Role          | Email             | Can do                                              |
|---------------|-------------------|-----------------------------------------------------|
| admin         | admin@kms.test    | Everything, incl. master data & editing reconciled  |
| office_clerk  | clerk@kms.test    | Upload, enter payments, update cheques, dashboard   |
| viewer        | viewer@kms.test   | Dashboard & shop history (read-only)                |

## Try the import

A ready-made file lives at [samples/sample_cash_form.xlsx](samples/sample_cash_form.xlsx).
Go to **Import**, pick dealership **Manchee** → route **GALLE / ALUTHGAMA**, upload
it, and you'll see the Parse → Match → Confirm preview exercising exact matches,
a truncated fuzzy match, a repeated outlet, a subtotal/section row, a float
artefact, and a brand-new shop. A `.pdf` export of the same template works too
(text-extracted, not OCR — a scanned/photographed PDF won't parse).

## Architecture

- **Services** (`app/Services`): `CashFormParser`, `ShopMatcher`,
  `CashFormImporter`, `PaymentReconciler`, `AnalyticsService` — controllers and
  Livewire components stay thin; business logic lives in services.
- **Livewire** (`app/Livewire`): master-data CRUD, import flow, reconciliation,
  dashboard, shop drill-down, cheques.
- **Ledger**: every reconciled line writes a `shop_transactions` row powering the
  consolidated shop view and dashboard analytics.
- **Owner**: K.M.S. DISTRIBUTORS is a fixed constant in `config/kms.php`
  (never selected). Fuzzy-match thresholds are also tunable there.

## Tests

```bash
php artisan test
```

Covers name normalization & matching tiers, parser nuances, the import +
reconcile flow end-to-end, line-balance/cancellation business rules, analytics
aggregation, the cheque lifecycle, exports, and page rendering.
