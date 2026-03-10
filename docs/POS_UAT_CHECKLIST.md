# POS UAT Checklist (Release Readiness)

Run this checklist on staging before packaging release.

## Pre-check

1. `php artisan migrate --force`
2. `php artisan demo:seed-pos`
3. Login credentials:
   - Owner: `owner@example.com / password`
   - Manager: `manager@example.com / password`
   - Pharmacist: `pharmacist@example.com / password`
   - Cashier: `cashier@example.com / password`

## Cashier flow

1. Login as cashier.
2. Open POS.
3. Add medicine by barcode (`F3`).
4. Verify low-stock/near-expiry badges and warnings show correctly.
5. Complete cash sale with exact paid amount.
6. Confirm receipt link opens and prints.
7. Hold a cart and resume it.
8. Try to checkout with insufficient payment; verify checkout is blocked.

## Manager flow

1. Login as manager.
2. Perform high-discount checkout and approve with manager password.
3. Void a completed sale with reason.
4. Open POS Queue and replay pending/failed entries.

## Pharmacist flow

1. Open POS and select pending prescription.
2. Complete sale with prescription-linked medicine.
3. Verify prescription status updates (`pending -> partially_dispensed/dispensed`).

## Owner flow

1. Open User Management and verify role assignments.
2. Open Reports page and export CSV/PDF.
3. Trigger one-click backup and verify zip download.

## Pass criteria

- No blocking UI errors.
- Checkout blockers and approval gates behave as configured.
- Stock changes are correct after sale, void, and queue replay.
- Receipt, reports, and backup exports work.
