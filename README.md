# Tamen API — Laravel 12 Backend

Backend for **Tamen** (تمام), a multi-company vehicle insurance platform with a
Flutter customer app, an officer verification app, and an Angular admin panel.

## Stack

- PHP 8.2 / Laravel 12, Laravel Sanctum (token auth)
- MySQL (production) / SQLite (local tests)
- Standard API envelope: `{ success, message, data, meta }` — see `app/Support/ApiResponse.php`

## Quick start (local)

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed --class=RolesAndPermissionsSeeder
php artisan serve
```

## Demo data

`DemoDataSeeder` fills the database with realistic data for the admin panel:
4 companies, branches, products/plans/pricing rules/requirements, 26 customers
with vehicles, 6 officers, insurance requests, policies, invoices and payments
(last 11 months), claims in every status, verifications for the last 14 days,
notifications, activity and audit logs.

```bash
php artisan db:seed --class=DemoDataSeeder --force
```

It is **idempotent** — safe to re-run; it only inserts missing records.

Accounts created/updated by the seeder:

| Account | Role | Password |
| --- | --- | --- |
| `admin@tamen.ly` | Super admin | unchanged (set previously) |
| `company@libya-ins.ly` | Libya Insurance admin | unchanged |
| `admin@watan.ly`, `admin@aman.ly` | Company admins | `Tamen@2026` |
| `OFFICER-001` … `OFFICER-006` | Officers | `officer123` |

### Lost the super admin password?

```bash
# Generate a random strong password and print it
php artisan tamen:admin-password admin@tamen.ly

# Or set a specific one
php artisan tamen:admin-password admin@tamen.ly --password="NewStrongPass123"
```

## API surface (`/api/v1`)

- `customer/*` — registration, catalog, vehicles, quotes, requests, claims, payments, policies, notifications
- `officer/*` — login, verify serial/QR, history, stats
- `admin/*` — dashboard, companies, branches, staff, products, plans, pricing rules,
  requirements, insurance requests, claims, policies, billing, customers, vehicles,
  officers, reports, audit logs, settings

New in this version:

- `admin/claims`, `admin/claims/{claim}/{review|approve|reject|pay|close}` — claims workflow
- `customer/claims` + document upload and cancel
- `admin/settings` (GET/PATCH) — typed system settings (`monthly_target`, currency, SLA …)
- `admin/dashboard/overview` and `charts` now return growth rates, top companies,
  recent requests/claims, monthly series for policies/payments/requests and 14-day verifications

Filtering convention for all admin lists: `?search=&status=&company_id=&date_from=&date_to=&page=&per_page=&sort=-created_at`.

## Tests

```bash
php artisan test
```

## Deploy notes

1. Upload the code, run `composer install --no-dev --optimize-autoloader`.
2. `php artisan migrate --force` to apply the `settings` table and claims review columns.
3. `php artisan db:seed --class=DemoDataSeeder --force` only if you want demo data.
4. `php artisan optimize` (config/route/view cache).
