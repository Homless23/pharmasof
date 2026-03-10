# Pharmacy Management System Review Context (For Claude)

Use this file as the full context for codebase review.

## 1. Product Goal
- Build a sellable pharmacy management software (Laravel) with strict business-logic correctness.
- Primary focus: POS + inventory correctness and operational safety for independent pharmacies.
- Tech/runtime target: PHP 8.2 compatibility.

## 2. Stack and Runtime
- Framework: Laravel 11
- Language: PHP 8.2
- UI: Blade + Livewire 4
- DB: MySQL (not SQLite)
- PDF export: `barryvdh/laravel-dompdf`
- Asset pipeline: Vite build output under `public/build`

Reference:
- [composer.json](/c:/pharmasoft/composer.json)
- [routes/web.php](/c:/pharmasoft/routes/web.php)

## 3. Core Business Scope Implemented
- Inventory
  - Medicine catalog with active/inactive/archive states.
  - Batch-level stock with FEFO allocation.
  - Expired stock blocked for sale.
  - Negative stock blocked at service layer.
  - Batch correction flow with reason + audit trail table.
- POS
  - Cart and checkout via Livewire.
  - Line discount + bill discount with approval rules.
  - Tax calculation at quote level.
  - Payment methods: cash/card/mobile/credit.
  - Idempotency key for checkout to avoid duplicates.
  - Hold/resume carts.
  - Queue fallback/replay for transient failures.
- Prescriptions
  - Prescription-linked dispensing validation and remaining tracking integration.
- Access control
  - Role-based route protection (Owner, Manager, Pharmacist, Cashier behavior).
  - Sensitive actions throttled and approval-gated.
- Audit/ops
  - Audit logs UI + CSV/PDF export.
  - Health/smoke command gates available.

## 4. Important Business Rules (Must Not Regress)
- FEFO deduction must be atomic with sale completion.
- Sale completion must not allow negative stock.
- Expired batches must never be sold.
- Cashier cannot override price unless Manager/Owner.
- Discounts above thresholds require approval.
- Backdated edits/sales require approval.
- Refunds/void must restore stock with proper authorization.
- Idempotency must prevent duplicate sales/stock deduction.

Primary code:
- [SaleService.php](/c:/pharmasoft/app/Services/SaleService.php)
- [InventoryService.php](/c:/pharmasoft/app/Services/InventoryService.php)
- [PosTerminal.php](/c:/pharmasoft/app/Livewire/PosTerminal.php)

## 5. Main Routes/Modules
- POS: `/pos`
- Medicines: `/medicines`
- Inventory batches: `/inventory/batches`
- Purchases + supplier ledger/payments: `/purchases`, `/suppliers`
- Reports: `/reports`
- POS operations and queue admin: `/pos/operations`, `/admin/pos-queue`
- Audit logs: `/admin/audit-logs`
- Install flow (locked by install lock logic): `/install` routes

Reference:
- [web.php](/c:/pharmasoft/routes/web.php)

## 6. Recent UX Hardening Completed
- Medicines/index: filters, sort, compact table toggle, sticky table header, cleaner action hierarchy.
- Inventory batches: filters (risk/search/sort), compact/sticky table improvements.
- POS:
  - Role-aware price input disable in UI for non-manager/owner.
  - Better keyboard guard (`F10` only when checkout enabled).
  - Barcode Enter-to-add behavior.
  - Better dense table styling and empty states.
- Shared CSS/JS utilities:
  - `btn-danger`, `pill-danger`, `pill-warn`
  - `table-sticky`, `table-compact`
  - compact-toggle JS behavior

Reference files:
- [medicines/index.blade.php](/c:/pharmasoft/resources/views/medicines/index.blade.php)
- [inventory/batches.blade.php](/c:/pharmasoft/resources/views/inventory/batches.blade.php)
- [pos-terminal.blade.php](/c:/pharmasoft/resources/views/livewire/pos-terminal.blade.php)
- [app.css](/c:/pharmasoft/resources/css/app.css)
- [app.js](/c:/pharmasoft/resources/js/app.js)
- [pos-terminal.js](/c:/pharmasoft/resources/js/pos-terminal.js)

## 7. Operational Gates (Current)
- `php artisan app:deployment-health-check` passes.
- `php artisan app:smoke-check` passes.
- `public/build/manifest.json` exists and is used by `@vite`.
- Targeted POS/inventory tests pass.

Known warning debt:
- PHP 8.5 deprecation noise around PDO MySQL SSL constant path in `config/database.php`.
- Product target remains PHP 8.2, but cleanup is still recommended.

## 8. Security/Compliance Notes
- Requirement: avoid plain PII in activity logs (patient names/phones must be masked or omitted in log messages).
- Install route should remain one-time locked in production state.
- Role checks exist both at route and service validation points.

## 9. What I Need From You (Claude)
Please perform a strict code review focused on defects, regressions, and sellability risks.

Prioritize output in this exact order:
1. P0 defects (data corruption, stock/financial integrity, auth bypass, tenancy leak, install security).
2. P1 defects (maintainability risks likely to cause production incidents).
3. Missing tests for critical paths.
4. Concrete patch suggestions per issue (file + function + change).

Constraints for your review:
- Do not invent modules/features not present.
- Do not suggest broad rewrites unless unavoidable.
- Keep recommendations PHP 8.2-compatible.
- Treat POS/inventory transactional correctness as highest priority.

## 10. Suggested Review Checklist
- Transaction boundaries and lock correctness (`DB::transaction`, `lockForUpdate`).
- FEFO allocation and stock deduction race conditions.
- Idempotency correctness under retries.
- Discount/tax/total math precision and edge cases.
- Approval flow correctness and brute-force protections.
- Role enforcement consistency (routes, controllers, services, UI hints vs backend authority).
- Tenant/pharmacy scoping across reports and admin endpoints.
- Install flow lock hardening and post-install attack surface.
- Audit log completeness and PII masking.
- High-risk test coverage gaps (POS happy path + break path).

## 11. Commands You Can Ask Me To Run
- `php artisan app:deployment-health-check`
- `php artisan app:smoke-check`
- `php artisan test --filter="PosTerminalHardeningTest|SaleServiceTest|BatchCorrectionWorkflowTest|PosQueueServiceTest|PosHoldServiceTest"`
- `php artisan route:list`

## 12. Optional Prompt Wrapper (Copy/Paste)
```text
Review this Laravel pharmacy-management codebase with strict business-logic focus.
Use the attached context file as source of truth.

Output format:
1) Findings (P0 first, then P1), each with:
   - Severity
   - Why it matters
   - Exact file + function
   - Minimal patch recommendation
2) Missing tests for each critical risk.
3) Final go/no-go for production readiness.

Constraints:
- No hallucinations.
- No framework rewrites.
- PHP 8.2-compatible suggestions only.
- Prioritize POS, inventory integrity, approvals, and tenancy isolation.
```
