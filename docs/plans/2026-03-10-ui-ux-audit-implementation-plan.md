# UI/UX Audit Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Apply the UI/UX audit across all pages with a four-PR sequence that standardizes modals, typography, and shared components without changing behavior.

**Architecture:** Centralize modal behavior in `resources/js/app.js`, migrate markup to data attributes, normalize fonts in `resources/css/app.css`, and standardize repeated Blade blocks via existing components. Preserve rendered HTML for component extraction.

**Tech Stack:** Laravel Blade, Livewire, Vite, plain JS, CSS.

---

### Task 1: Prep and inventory modal usage (PR 1 scope baseline)

**Files:**
- Inspect: `resources/js/app.js`
- Inspect: `resources/views/**`

**Step 1: Locate modal open/close triggers**

Run: `rg -n "data-modal-open|data-modal-close|modal-overlay|Escape|keydown|onclick" resources/views`
Expected: List of modal locations and any inline scripts to migrate in PR 2.

**Step 2: Capture active modal behavior in app.js**

Open: `resources/js/app.js`
Expected: Identify current `activeModalId`, focus handling, and Escape handling.

**Step 3: Commit (baseline note only)**

Run:
```bash
git status --short
```
Expected: No changes yet.

### Task 2: PR 1 - Implement focus trap + focus restore improvements

**Files:**
- Modify: `resources/js/app.js`

**Step 1: Add helpers for focus management**

Implement helper logic:
```js
const isModalOpen = (modalId) => Boolean(modalId && getModal(modalId));
const isElementInDom = (element) => element instanceof HTMLElement && document.body.contains(element);
```

**Step 2: Update open behavior to close existing modal first**

Implement:
```js
if (activeModalId && activeModalId !== nextModalId) {
  setModalVisibility(activeModalId, false);
}
```
Expected: Only one modal open at a time; opener updates to latest trigger.

**Step 3: Add opt-out for focus trap**

Implement:
```js
const modalContainer = modal.querySelector('.modal');
const disableTrap = modal.hasAttribute('data-modal-no-trap');
```
Use `disableTrap` to skip Tab cycling only.

**Step 4: Update Tab/Shift+Tab trap logic**

Implement:
```js
if (event.key === 'Tab' && activeModalId && !disableTrap) {
  // existing cycling logic
}
```
Expected: Tab cycles only when trap is enabled.

**Step 5: Ensure initial focus and focus restore always run**

Implement:
```js
const origin = modalTriggerById.get(modalId);
const fallback = document.body;
const target = isElementInDom(origin) ? origin : fallback;
(target || document.body).focus();
```
Expected: Focus restore always occurs, with fallback to `document.body`.

**Step 6: Escape no-op when no modal open**

Implement:
```js
if (event.key === 'Escape' && activeModalId) {
  closeAllModals();
}
```
Expected: Escape does nothing when no modal is open.

**Step 7: Manual verification (PR 1)**

Run app and verify:
- Open/close modal; Tab and Shift+Tab cycle inside modal.
- `data-modal-no-trap` modal allows Tab to escape; focus restore still works.
- Opener removed from DOM before close focuses `document.body`.

**Step 8: Commit**

```bash
git add resources/js/app.js
git commit -m "feat(ui): add modal focus trap and restore"
```

### Task 3: PR 2 - Migrate legacy modal markup and remove inline modal scripts

**Files:**
- Modify: `resources/views/medicines/index.blade.php`
- Modify: `resources/views/inventory/batches.blade.php`
- Modify: `resources/views/suppliers/index.blade.php`
- Modify: `resources/views/purchases/show.blade.php`
- Modify: `resources/views/modules/notifications.blade.php`
- Modify: `resources/views/modules/vendor-chat.blade.php`
- Modify: `resources/views/admin/pharmacies/index.blade.php`
- Modify: any other Blade view found by search

**Step 1: Remove inline modal toggles**

Run: `rg -n "onclick=|document.getElementById\(|Escape|keydown" resources/views`
Expected: Identify inline modal scripts to replace with data attributes.

**Step 2: Standardize modal open/close attributes**

Update modal triggers:
```html
<button data-modal-open="modal-id" aria-controls="modal-id" aria-expanded="false">...</button>
```
Update close buttons:
```html
<button data-modal-close data-modal-target="modal-id">...</button>
```
Expected: All modals open/close via data attributes only.

**Step 3: Remove page-local Escape handlers**

Delete inline keydown listeners related to modals.
Expected: Escape handled globally in `resources/js/app.js` only.

**Step 4: Manual verification (PR 2)**

- All migrated modals open/close via data attributes.
- No inline scripts remain for modals.

**Step 5: Commit**

```bash
git add resources/views
git commit -m "refactor(ui): migrate modals to data attributes"
```

### Task 4: PR 3 - Typography cleanup

**Files:**
- Modify: `resources/css/app.css`
- Modify: any other CSS files found by search

**Step 1: Find any stray font families or imports**

Run: `rg -n "Noto Sans|Sora|Nunito|Figtree|font-family" resources`
Expected: Any stray font-family declarations or imports.

**Step 2: Remove outlier font-family declarations**

Ensure only `var(--font-heading)` and `var(--font-body)` are used.
Expected: No non-system font stacks beyond Lexend/Source Sans 3.

**Step 3: Manual verification (PR 3)**

- Typography consistent on search inputs, POS checkout button, metric cards.
- No Google Fonts network requests for Noto Sans, Sora, Nunito, or Figtree remain.

**Step 4: Commit**

```bash
git add resources/css/app.css
git commit -m "style(ui): normalize typography"
```

### Task 5: PR 4 - Blade component extraction (identical HTML)

**Files:**
- Use: `resources/views/components/page-hero.blade.php`
- Use: `resources/views/components/filter-bar.blade.php`
- Use: `resources/views/components/empty-state.blade.php`
- Use: `resources/views/components/modal-footer.blade.php`
- Modify: any Blade views that duplicate these patterns

**Step 1: Identify repeated patterns**

Run: `rg -n "page-hero|filter-bar|empty-state|modal-footer" resources/views`
Expected: List of views with repeated markup suitable for components.

**Step 2: Replace repeated markup with components**

Use existing components and pass slots/props so rendered HTML is identical.
Expected: Byte-for-byte identical HTML output compared to pre-change markup.

**Step 3: Manual verification (PR 4)**

- Diff rendered HTML output before/after for one view per component type.
- Visual check: no layout or styling regressions.

**Step 4: Commit**

```bash
git add resources/views
git commit -m "refactor(ui): extract shared blade components"
```

---

## Notes
- PDF/print templates are out of scope for all PRs:
  - `resources/views/reports/pdf.blade.php`
  - `resources/views/admin/audit-logs/pdf.blade.php`
  - `resources/views/sales/receipt.blade.php`
- If this workspace is not a git repo, initialize git before commits or adapt commit steps to your VCS workflow.
