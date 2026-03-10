# PharmaSoft

Multi-tenant pharmacy management app built on Laravel 11 + Livewire (PHP 8.2).

## Core Modules
- POS with FEFO stock allocation, approvals, hold/resume carts, queue fallback.
- Medicines lifecycle: create, update, activate/deactivate, archive, restore.
- Inventory batches with corrective adjustments and required reason logging.
- Purchases, supplier payable ledger, PO payments.
- Reports + CSV/PDF export.
- Admin: users, pharmacies, audit logs, POS queue, backup export.

## Requirements
- PHP 8.2+
- MySQL 8+
- Composer
- Node.js + npm (for asset build)

## Local Setup
1. `composer install`
2. Copy `.env.example` to `.env` and set MySQL credentials.
3. `php artisan key:generate`
4. `php artisan migrate --force`
5. `php artisan db:seed --force`
6. `npm ci`
7. `npm run build`
8. `php artisan serve --host=127.0.0.1 --port=8000`

## Installer Lock
- Web installer routes (`/install`) are blocked once `storage/app/installed.lock` exists.
- Lock file is created after license activation in install flow.
- Maintenance command:
  - `php artisan app:install-lock status`
  - `php artisan app:install-lock lock`
  - `php artisan app:install-lock unlock --owner-email=<owner@email> --owner-password=<password>`
  - Local/testing emergency path: `php artisan app:install-lock unlock --force`

## Roles
- `Owner`: global/administrative authority.
- `Manager`: branch operations + approvals.
- `Pharmacist`: dispensing and operational workflows.
- `Cashier`: POS-focused role with stricter safeguards.

## Tenancy
- Branch context resolved per current pharmacy.
- Route model binding for tenant-sensitive resources is pharmacy scoped.
- Reports enforce explicit pharmacy filters where applicable.

## Runtime Gates
- Deployment health gate:
  - `php artisan app:deployment-health-check`
- Smoke gate:
  - `php artisan app:smoke-check`
- Optional strict E2E evidence enforcement:
  - `php artisan app:smoke-check --require-e2e`

## E2E Gate
- Script: `scripts/e2e_gate.mjs`
- Covers login -> POS sale -> receipt -> reports screenshots.
- Artifacts path: `storage/logs/e2e-artifacts`

## Suggested Release Sequence
1. `php artisan config:clear`
2. `php artisan route:clear`
3. `php artisan view:clear`
4. `php artisan migrate --force`
5. Build and publish assets (`public/build/*`).
6. `php artisan app:deployment-health-check`
7. `php artisan app:smoke-check`
8. (Optional strict) `php artisan app:smoke-check --require-e2e`

## Rollback
- Keep DB backups before migrations.
- If release fails after migration:
  - restore DB backup
  - restore previous `public/build/*`
  - clear caches (`php artisan optimize:clear`)

## Notes
- License middleware blocks runtime access when license is invalid/expired (outside local/testing).
- Audit logs mask key PII fields and record model changes across critical entities.
