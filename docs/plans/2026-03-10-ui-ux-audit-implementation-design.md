# UI/UX Audit Implementation Design

Date: 2026-03-10
Scope: Apply UI/UX audit actions across all dashboard and app pages, excluding PDF/print templates.

## Goals
- Unify modal behavior and accessibility.
- Eliminate legacy modal markup/scripts.
- Normalize typography to the intended system fonts.
- Extract repeated Blade UI patterns without changing rendered HTML.

## Non-Goals
- No changes to PDF/print templates: `resources/views/reports/pdf.blade.php`, `resources/views/admin/audit-logs/pdf.blade.php`, `resources/views/sales/receipt.blade.php`.
- No visual redesign beyond audit items.

## Sequencing (PR-sized commits)
1. **PR 1 - Modal focus handling only**
   - Add focus trap, initial focus, and focus restore in `resources/js/app.js`.
   - No markup changes.
2. **PR 2 - Modal markup migration**
   - Migrate all legacy modals to `data-modal-open`/`data-modal-close`.
   - Remove inline modal scripts and legacy Escape handlers.
3. **PR 3 - Typography cleanup**
   - Remove stray font-family overrides so Lexend + Source Sans 3 are consistent.
4. **PR 4 - Blade component extraction**
   - Extract repeated UI blocks (page hero, filter bar, empty state, modal footer actions).
   - Rendered HTML must be byte-for-byte identical to replaced markup.

## Modal Behavior Design
- **Open:** Triggered by `data-modal-open="modal-id"`. Store opener element, show overlay, set initial focus, activate trap unless `data-modal-no-trap`.
- **Close:** Triggered by `data-modal-close`, overlay click, or `Escape`. Hide overlay, deactivate trap, restore focus.
- **Opt-out:** `data-modal-no-trap` disables Tab cycling only. Initial focus and focus restore remain active because they are always safe and beneficial regardless of trap state.
- **Escape idle:** `Escape` is a no-op if no modal is currently open.
- **Focus restore fallback:** If opener is missing from DOM, focus falls back to `document.body`.
- **Multiple open requests:** If a modal open is triggered while another modal is already open, the existing modal closes first and the opener reference updates to the new trigger.

## Typography Design
- Remove the following CSS font-family overrides so system fonts are consistent:
  - `.search-wrap input` (Noto Sans)
  - `.pos-btn-checkout` (Sora/Nunito)
  - `.metric-card__value` (Figtree)

## Blade Component Extraction
- Target repeated patterns:
  - Page hero (icon, title, subtitle)
  - Filter/action bar
  - Empty state
  - Modal footer actions
- Constraint: Rendered HTML output must be byte-for-byte identical to the markup it replaces.
- PDF/print templates are out of scope.

## Error Handling
- Missing modal target IDs fail gracefully without console errors or partial UI state.
- Focus trap activates only when focusable elements exist; otherwise fallback to modal container.

## Testing / Verification
- **PR 1:**
  - Open/close modal; Tab and Shift+Tab cycle inside modal.
  - `data-modal-no-trap` allows Tab to escape; focus restore still works.
  - Opener removed from DOM before close falls back to `document.body`.
- **PR 2:**
  - All migrated modals open/close via data attributes; no inline scripts remain.
- **PR 3:**
  - Typography consistent on pages with search inputs, POS checkout button, metric cards.
  - No Google Fonts network requests for Noto Sans, Sora, Nunito, or Figtree remain.
- **PR 4:**
  - Diff rendered HTML output before/after component extraction on at least one view per component type.

## Out of Scope (All PRs)
- `resources/views/reports/pdf.blade.php`
- `resources/views/admin/audit-logs/pdf.blade.php`
- `resources/views/sales/receipt.blade.php`
