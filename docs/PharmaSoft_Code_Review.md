# PharmaSoft — Strict Code Review
**Scope:** Services + Models reviewed against business rules in CLAUDE_SYSTEM_REVIEW.md  
**Verdict:** ❌ NOT production-ready — 4 P0 defects must be patched before any live deployment.

---

## P0 Defects — Data Corruption / Financial / Auth / Tenancy

---

### P0-1 · `allocateFefo` has no pharmacy scope → cross-pharmacy stock deduction

**File:** `app/Services/InventoryService.php` — `allocateFefo()`  
**Why it matters:** This is the most critical bug in the codebase. The FEFO query filters only by `medicine_id` — there is no `pharmacy_id` filter. In a multi-pharmacy deployment, a sale at Pharmacy A can legally allocate and deduct stock from batches that belong to Pharmacy B if both pharmacies carry the same medicine. Stock corruption and financial loss on both sides.

```php
// CURRENT — missing pharmacy scope:
$batches = Batch::query()
    ->where('medicine_id', $medicineId)
    ->where('quantity_remaining', '>', 0)
    ->whereDate('expiry_date', '>=', CarbonImmutable::today()->toDateString())
    ->orderBy('expiry_date')
    ->orderBy('id')
    ->lockForUpdate()
    ->get();
```

**Patch:** Add `pharmacy_id` as a required parameter and filter on it:

```php
public function allocateFefo(int $medicineId, int $requiredQty, int $pharmacyId): Collection
{
    $batches = Batch::query()
        ->where('pharmacy_id', $pharmacyId)   // ← ADD THIS
        ->where('medicine_id', $medicineId)
        ->where('quantity_remaining', '>', 0)
        ->whereDate('expiry_date', '>=', CarbonImmutable::today()->toDateString())
        ->orderBy('expiry_date')
        ->orderBy('id')
        ->lockForUpdate()
        ->get();
    // ... rest unchanged
}
```

Then update every call site in `SaleService::completeTransactional`:
```php
$allocations = $this->inventory->allocateFefo($medicineId, $requiredQty, $salePharmacyId);
```

Also audit `adjustStock` — it takes a raw `Batch` object so cross-pharmacy safety depends entirely on the caller passing the right batch. Add a `pharmacy_id` assertion inside `adjustStock` if you want defence-in-depth.

---

### P0-2 · `DocumentNumberService::next` has a race condition on first insert → duplicate sale/PO numbers

**File:** `app/Services/DocumentNumberService.php` — `next()`  
**Why it matters:** `lockForUpdate()` on a SELECT only prevents concurrent updates to an existing row. If the row does not yet exist (first sale ever at a pharmacy), two concurrent requests both receive `null` from `->first()`, both proceed to `Setting::query()->create(...)`, and both insert counter value `'1'`. Result: two sales get the same sale number `SAL-00000001`. This violates financial record uniqueness and idempotency.

```php
// CURRENT — unsafe on first insert:
$setting = $query->lockForUpdate()->first();
$next = 1;
if ($setting) {
    $next = ((int) $setting->value) + 1;
    $setting->update(['value' => (string) $next, ...]);
} else {
    Setting::query()->create([...]);  // ← two requests can both reach here
}
```

**Patch:** Use `insertOrIgnore` + re-select under lock to handle the first-insert race atomically:

```php
private function next(string $counterKey, string $prefix): string
{
    return DB::transaction(function () use ($counterKey, $prefix): string {
        $pharmacyId = app(CurrentPharmacy::class)->id();

        // Ensure the row exists before we lock it.
        Setting::query()->insertOrIgnore([
            'pharmacy_id' => $pharmacyId,
            'key'         => $counterKey,
            'value'       => '0',
            'value_type'  => 'int',
        ]);

        // Now lock the guaranteed-existing row.
        $setting = Setting::query()
            ->where('key', $counterKey)
            ->where('pharmacy_id', $pharmacyId)
            ->lockForUpdate()
            ->firstOrFail();

        $next = ((int) $setting->value) + 1;
        $setting->update(['value' => (string) $next, 'value_type' => 'int']);

        return sprintf('%s-%08d', $prefix, $next);
    });
}
```

Also add a unique DB constraint on `(pharmacy_id, key)` in the `settings` migration as a hard stop.

---

### P0-3 · `refund()` allows double-refund → duplicate stock restoration + double money returned

**File:** `app/Services/SaleService.php` — `refund()`  
**Why it matters:** `$qty = min((int) $itemInput['quantity'], $saleItem->quantity)` caps refund at the *sold* quantity, not the *unrefunded* quantity. There is no check of how much of a sale item has already been refunded. A manager can call `refund()` twice on the same sale item and both will pass validation, restoring stock twice and creating two refund payment records. The `Refund` and `RefundItem` models have no status/approval field to prevent this (noted also in model review).

**Patch — two parts:**

Part 1 — Add an `already_refunded_qty` guard inside the transaction:
```php
// Inside refund() foreach, after finding $saleItem:
$alreadyRefunded = \App\Models\RefundItem::query()
    ->where('sale_item_id', $saleItem->id)
    ->sum('quantity');

$maxRefundable = $saleItem->quantity - (int) $alreadyRefunded;
$qty = min((int) $itemInput['quantity'], $maxRefundable);
if ($qty <= 0) {
    throw new RuntimeException('Sale item has already been fully refunded.');
}
```

Part 2 — Add a `lockForUpdate` on the `SaleItem` row before reading it to prevent the race between two simultaneous refund requests:
```php
$saleItem = SaleItem::query()
    ->where('sale_id', $sale->id)
    ->where('id', (int) $itemInput['sale_item_id'])
    ->lockForUpdate()
    ->first();
```

Also: sale status should distinguish `'partially_refunded'` vs `'refunded'` — currently it always sets `'refunded'` regardless.

---

### P0-4 · `PosQueueService::replayPending` has no pharmacy scope → replays all pharmacies' failed sales

**File:** `app/Services/PosQueueService.php` — `replayPending()`  
**Why it matters:** The queue replay query has no `pharmacy_id` filter. If a superadmin or scheduled command calls `replayPending()`, it processes pending/failed checkouts from every pharmacy in the system in one batch. This is a tenancy isolation failure. A queue replay triggered in Pharmacy A's admin UI could process Pharmacy B's queued sales, creating sales under the wrong pharmacy context.

```php
// CURRENT — no pharmacy scope:
PosCheckoutQueue::query()
    ->whereIn('status', ['pending', 'failed'])
    ->orderBy('created_at')
    ->limit($limit)
    ->get()
```

**Patch:**
```php
public function replayPending(int $limit = 50, ?int $pharmacyId = null): int
{
    $query = PosCheckoutQueue::query()
        ->whereIn('status', ['pending', 'failed'])
        ->orderBy('created_at')
        ->limit($limit);

    if ($pharmacyId) {
        $query->where('pharmacy_id', $pharmacyId);
    }

    // ... rest unchanged
}
```

Callers should always pass `app(CurrentPharmacy::class)->id()` when invoking from a web context.

**Related:** `PosHoldService::listRecent()` has the same problem — no pharmacy scope. Held carts from all pharmacies appear in a single pharmacy's POS hold list.

```php
// PATCH for PosHoldService::listRecent:
public function listRecent(int $limit = 20, ?int $pharmacyId = null)
{
    $query = PosHoldCart::query()->orderByDesc('id')->limit($limit);
    if ($pharmacyId) {
        $query->where('pharmacy_id', $pharmacyId);
    }
    return $query->get();
}
```

---

## P1 Defects — Production Incident Risk

---

### P1-1 · `PosQueueService::updateOrCreate` resets a 'processed' entry back to 'pending'

**File:** `app/Services/PosQueueService.php` — `enqueueCheckout()`  
**Why it matters:** `updateOrCreate` unconditionally sets `status => 'pending'` on the matched row. If a transient error causes the client to re-submit the same idempotency key after the sale was already successfully processed, the queue entry is reset to `pending`, and `replayPending()` will attempt to re-execute the sale. Because `SaleService::completeTransactional` has an idempotency check at the top, the replay will return the existing sale without double-processing — but the queue entry is now in an incorrect state and will keep retrying until it hits `max_attempts`.

**Patch:** Guard the update:
```php
return PosCheckoutQueue::query()->updateOrCreate(
    ['pharmacy_id' => $pharmacyId, 'idempotency_key' => $idempotencyKey],
    // Only update if not already processed:
    fn ($q) => $q->whereNotIn('status', ['processed']),
    [ 'queued_by' => $queuedBy, 'payload' => $payload,
      'status' => 'pending', 'error_message' => $errorMessage ]
);
```
Or check first: if existing entry has `status = 'processed'`, return it immediately.

---

### P1-2 · `PrescriptionService::dispense` has no pharmacy scope check

**File:** `app/Services/PrescriptionService.php` — `dispense()`  
**Why it matters:** The prescription is fetched with `findOrFail($prescriptionId)` — no pharmacy filter. A sale at Pharmacy A can dispense against a prescription registered at Pharmacy B, decrementing the wrong pharmacy's prescription balance and corrupting the dispensing audit trail.

**Patch:**
```php
$prescription = Prescription::query()
    ->where('pharmacy_id', $salePharmacyId)  // pass $pharmacyId into dispense()
    ->with('items')
    ->findOrFail($prescriptionId);
```

Update the `PrescriptionService::dispense` signature to accept `int $pharmacyId` and apply it.

---

### P1-3 · Tax calculation double-applies bill discount to taxable subtotal

**File:** `app/Services/SaleService.php` — `quote()`  
**Why it matters:** When a cart has mixed tax-exempt and taxable items, `$taxableSubtotal` only accumulates taxable lines. But the full `$billDiscount` is then subtracted from `$taxableSubtotal` regardless of whether the discount was intended to apply to exempt items. In a cart of 70% tax-exempt items + a large bill discount, the tax base becomes `max(0, ...)` = 0, effectively zeroing tax that should still be owed on the taxable portion.

```php
// CURRENT — bill discount fully offsets taxable subtotal:
$taxable = max(0, $taxableSubtotal - max(0, $billDiscount));
```

**Patch** — apportion the bill discount proportionally to taxable vs exempt:
```php
$taxableRatio = $subtotal > 0 ? $taxableSubtotal / $subtotal : 0;
$taxableBillDiscount = round($billDiscount * $taxableRatio, 4);
$taxable = max(0, $taxableSubtotal - $taxableBillDiscount);
```

---

### P1-4 · `enforceCashierRestrictions` price lookup is outside transaction and uses wrong pharmacy scope

**File:** `app/Services/SaleService.php` — `enforceCashierRestrictions()`  
**Why it matters:** The catalog price check runs `DB::table('batches')->...->value('selling_price')` outside any lock. Between this check and the actual FEFO allocation, the batch price could change. More critically, the query uses `$soldBy->pharmacy_id` rather than `$salePharmacyId` — these differ for Owner-role users, meaning an Owner completing a sale for another pharmacy will have their price override silently pass even if the prices don't match.

**Patch:** Replace the raw query with a locked read, or — simpler and sufficient — validate the unit price against the batch price *after* FEFO allocation (when you already have the batch object under lock):

```php
// Inside the foreach ($allocations) loop, after FEFO allocation:
if (!$isManagerOrOwner && abs($unitPrice - (float)$batch->selling_price) > 0.001) {
    throw new RuntimeException('Only Manager/Owner can override POS unit price.');
}
```

This removes the racy pre-check entirely and validates against the actual allocated batch.

---

### P1-5 · `LicenseService::sign` uses `'fallback-license-secret'` if `APP_KEY` is empty

**File:** `app/Services/LicenseService.php` — `sign()`  
**Why it matters:** `config('app.key') ?: 'fallback-license-secret'` means that any deployment where `APP_KEY` is blank (misconfigured .env, stripped during Docker build, etc.) will silently produce a license signature against a known public string. An attacker who knows the fallback can forge a valid license payload.

**Patch:**
```php
private function sign(array $payload): string
{
    $secret = config('app.key');
    if (!$secret) {
        throw new \RuntimeException('APP_KEY is not set — cannot sign license payload.');
    }
    return hash_hmac('sha256', json_encode($payload, JSON_THROW_ON_ERROR), $secret);
}
```

---

## Missing Tests for Critical Paths

| Risk | Missing Test |
|---|---|
| P0-1: Cross-pharmacy FEFO | `SaleServiceTest`: two pharmacies with same `medicine_id` — assert only Pharmacy A's batches are deducted |
| P0-2: Counter race | `DocumentNumberServiceTest`: parallel concurrent calls to `nextSaleNumber()` — assert all returned numbers are unique |
| P0-3: Double refund | `SaleServiceTest`: refund same sale item twice — assert second call throws and stock is restored only once |
| P0-4: Queue replay tenancy | `PosQueueServiceTest`: two pharmacies with pending entries — assert `replayPending(pharmacyId: A)` does not touch Pharmacy B's entries |
| P1-2: Prescription cross-pharmacy | `PrescriptionServiceTest`: dispense with `prescription_id` from Pharmacy B against a Pharmacy A sale — assert exception |
| P1-3: Tax with exempt + bill discount | `SaleServiceTest::quote`: 100% tax-exempt cart with bill discount → tax must be 0; 50/50 cart with bill discount → tax proportional |
| P1-4: Cashier price override | `SaleServiceTest`: Cashier submits `unit_price` different from batch price — assert exception; Owner submits same — assert passes |

---

## From Model Review (Previously Flagged)

These are confirmed by the service code and remain open:

- **`RefundItem` missing `BelongsToPharmacy`** — all refund item access goes through `$refund->items()->create(...)` in the service, which is correct, but this is one accidental `RefundItem::find()` call away from a tenancy hole. Add the trait or a DB-level `pharmacy_id` column.
- **`Batch` has no `isExpired()` model method** — expired check in `refund()` is done inline as `$batch->expiry_date->isPast()`, which is correct but not reusable. Recommend `Batch::scopeNotExpired()` and `Batch::isExpired()` as noted previously.
- **`ActivityLog` PII masking** — `ActivityLogService::maskPii` handles the known fields (`first_name`, `last_name`, `phone_number`, `email`, `address_line_1`, `address_line_2`). However, `medical_history` and `allergies` from the `Patient` model are **not in the mask list** and would be logged in plaintext if a patient record is activity-logged.

---

## Final Verdict

| Area | Status |
|---|---|
| FEFO allocation correctness | ❌ P0 — cross-pharmacy bug |
| Stock deduction atomicity | ✅ Correct (lockForUpdate inside transaction) |
| Negative stock guard | ✅ Correct |
| Expired batch block | ✅ Correct |
| Idempotency on checkout | ✅ Correct (cache lock + DB check) |
| Duplicate sale numbers | ❌ P0 — race on first insert |
| Refund double-dip protection | ❌ P0 — missing |
| Queue replay tenancy | ❌ P0 — no pharmacy scope |
| Approval + rate limit on discounts | ✅ Solid |
| Approver credential brute-force | ✅ RateLimiter correctly applied |
| Void authorization | ✅ Correct |
| Role enforcement (service layer) | ✅ Consistent |
| Purchase tenancy checks | ✅ Correct |
| License signing | ⚠️ P1 — fallback secret risk |
| PII masking | ⚠️ Incomplete — `medical_history`/`allergies` not masked |

**Go/No-Go: NO-GO.** Fix P0-1 through P0-4 and add the corresponding tests before any production deployment.
