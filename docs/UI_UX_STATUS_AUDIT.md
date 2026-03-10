# PharmaSoft UI/UX Current Status Audit

Date: 2026-03-09  
Scope: Current implemented UI/UX in `resources/views`, `resources/css/app.css`, `resources/js/app.js`, and route wiring in `routes/web.php`.

## 1. Executive Snapshot

The product currently uses a centralized Blade dashboard shell with a shared CSS design system and route-aware page theming. Most core pages now follow the same visual language (hero + card + table + modal patterns). The design direction is currently a muted, pharmacy-oriented, low-eye-strain style with restrained contrast and calmer interactions.

High-level status:
- Design system centralization: strong
- Page consistency: medium-high
- Modal consistency: medium (mixed legacy + new data-attribute approach)
- Accessibility baseline: medium
- Interaction quality: medium-high
- Technical UI debt: moderate and actionable

## 2. UI Architecture

Primary shell:
- Layout file: `resources/views/layouts/dashboard.blade.php`
- Global assets: `@vite(['resources/css/app.css', 'resources/js/app.js'])`
- Route-aware body class mapping: `page--*` class assigned by `request()->routeIs(...)`
- Sidebar active-state logic present for key routes

Content architecture:
- Most authenticated pages extend `layouts.dashboard`
- Page sections commonly use:
  - `page-hero`
  - `section-card` or `card`
  - `table table-animated` and `table-wrap`
  - modal overlays (`modal-overlay`, `modal`)

Special rendering contexts:
- PDF/print templates have their own isolated CSS:
  - `resources/views/reports/pdf.blade.php`
  - `resources/views/admin/audit-logs/pdf.blade.php`
  - `resources/views/sales/receipt.blade.php`

## 3. Design System Tokens (Current)

Source: `resources/css/app.css` (`:root`)

Core visual tokens:
- Background: `--clr-bg: #f4f7f8`
- Surface: `--clr-surface: #ffffff`
- Border: `--clr-border: #d6dee4`
- Text: `--clr-text: #1f2a37`
- Soft text: `--clr-text-soft: #4c5b67`
- Muted text: `--clr-text-muted: #7a8a97`
- Primary action blue/teal: `--clr-blue: #2f6f79`
- Sidebar: `--clr-sidebar: #16212f`

Action/status tokens:
- Success: `--clr-green`, `--clr-green-bg`, `--clr-green-border`
- Danger: `--clr-red`, `--clr-red-bg`, `--clr-red-border`
- Warning: `--clr-amber`, `--clr-amber-bg`, `--clr-amber-border`

Shape and elevation:
- Radius tokens: `--radius-md`, `--radius-lg`, `--radius-full`
- Shadow tokens: `--shadow-sm`, `--shadow-md`, `--shadow-lg`

Page theme accents:
- `page--dashboard`, `page--medicines`, `page--inventory`, `page--purchases`, `page--suppliers`, `page--reports`, `page--config`, `page--contacts`, `page--notifications`, `page--vendor-chat`, `page--audit`, `page--pharmacies`, `page--users`, `page--queue`, `page--operations`, `page--terminal`

## 4. Typography Status

Current primary stack:
- Heading font: `Lexend`
- Body font: `Source Sans 3`
- Imported at top of `resources/css/app.css`

Detected inconsistencies still in CSS:
- `font-family: 'Noto Sans', sans-serif;` in `.search-wrap input`
- `font-family: 'Sora', 'Nunito', sans-serif;` in `.pos-btn-checkout`
- `font-family: 'Figtree', sans-serif;` in `.metric-card__value`

Implication:
- Typography mostly standardized, but not fully unified.

## 5. Core Component Inventory

Base components currently defined in `app.css`:
- Layout: `.app-shell`, `.sidebar`, `.main-content`
- Containers: `.card`, `.section-card`, `.data-card`
- Headers: `.page-hero`, `.page-hero__icon`, `.page-hero__subtitle`
- Buttons: `.btn`, `.btn-primary`, `.btn-soft`, `.btn-danger`, `.btn-warn`, `.btn-ghost`, `.btn-icon`, `.sidebar-logout`
- Inputs/forms: `.form-grid`, `.field`, `input/select/textarea` focus styles
- Tables: `.table`, `.table-animated`, `.table-wrap`, `.table-compact`
- Tags/states: `.pill`, `.badge-*`, `.low-stock-badge`
- Alerts/empty states: `.flash`, `.alert-banner-*`, `.empty-state`
- POS specific: `.pos-grid`, `.pos-main`, `.pos-summary`, `.pos-toolbar`, `.summary-box`, `.payment-grid`, `.quick-cash-grid`, `.pos-btn-checkout`
- Modal: `.modal-overlay`, `.modal`, `.modal__header`, `.modal__title`, `.modal__close`

Animation usage:
- Global animations exist (`fadeSlideUp`, `fadeSlideIn`, `scaleIn`, etc.)
- Reduced-motion override exists with `prefers-reduced-motion: reduce`

## 6. Interaction Model

Global JS behavior (`resources/js/app.js`):
- Table compact toggle via `data-table-compact-toggle`
- Modal APIs:
  - Open via `data-modal-open="<id>"`
  - Close via `data-modal-close` (+ optional `data-modal-target`)
  - Overlay click closes modal
  - `Escape` closes all modals

Critical CSS behavior:
- `.modal-overlay[hidden] { display: none !important; }` ensures hidden modals are truly invisible

Legacy interaction patterns still present:
- Multiple pages still use inline `onclick="document.getElementById(...).hidden = ..."`
- Several views still contain page-local Escape handlers

## 7. Modal Status Matrix

New global pattern fully used:
- `modules/contacts.blade.php` (data attributes + modal close button)

Legacy inline modal pattern still used:
- `medicines/index`
- `inventory/batches`
- `suppliers/index`
- `purchases/show`
- `modules/notifications`
- `modules/vendor-chat`
- `admin/pharmacies/index`

Observation:
- Modal behavior works globally now, but implementation style is mixed and duplicated.

## 8. Route-to-UI Coverage

Authenticated dashboard shell routes and primary views:
- `/dashboard` -> `dashboard.blade.php` (overview cards, reorder intelligence, expiring table, side insights)
- `/pos` -> `pos/index.blade.php` + `livewire/pos-terminal.blade.php` (high-density POS workflow)
- `/pos/operations` -> `pos/operations.blade.php` (void sale operation form)
- `/medicines` -> `medicines/index.blade.php` (catalog table + add/edit modals)
- `/inventory/batches` -> `inventory/batches.blade.php` (batch controls + adjust modal)
- `/suppliers` -> `suppliers/index.blade.php` (supplier table + add modal)
- `/suppliers/{supplier}/ledger` -> `suppliers/ledger.blade.php` (financial and PO ledger)
- `/purchases` -> `purchases/index.blade.php` (PO listing + filter chips)
- `/purchases/create` -> `purchases/create.blade.php` (PO drafting form)
- `/purchases/{purchaseOrder}` -> `purchases/show.blade.php` (PO details + payment modal)
- `/reports` -> `reports/index.blade.php` (filters + metrics + report table)
- `/modules/configuration` -> `modules/configuration.blade.php` (settings console)
- `/modules/contacts` -> `modules/contacts.blade.php` (contacts list + add modal)
- `/modules/notifications` -> `modules/notifications.blade.php` (notifications list + create modal)
- `/modules/vendor-chat` -> `modules/vendor-chat.blade.php` (chat log + add modal)
- `/admin/pos-queue` -> `admin/pos-queue/index.blade.php` (queue table + replay controls)
- `/admin/users` -> `admin/users/index.blade.php` (create/edit user management)
- `/admin/pharmacies` -> `admin/pharmacies/index.blade.php` (pharmacy table + add modal)
- `/admin/audit-logs` -> `admin/audit-logs/index.blade.php` (audit table + filters + exports)

Non-shell UI routes:
- `/login` -> `auth/login.blade.php`
- `/install` -> `install/index.blade.php`
- `/sales/{sale}/receipt` -> `sales/receipt.blade.php`

## 9. Accessibility and Readability Status

Strengths:
- Explicit labels used in most forms
- Keyboard escape closes modals globally
- Focus-visible states defined for controls
- Reduced-motion media query implemented
- Color system mostly low-strain after latest changes

Known gaps:
- Not all modal open buttons expose explicit `aria-controls` / `aria-expanded`
- No focus trap in modal dialogs
- No automatic focus return to opener on modal close
- Many inline controls rely on color without icon/text redundancy in some contexts
- Some font-family leftovers create visual inconsistency

## 10. Responsiveness Status

Current behavior:
- Shell collapses sidebar in POS mode via `body.is-pos-mode`
- Mobile/tablet rules exist for hero and metric strips (`@media max-width: 1100px`, `640px`)
- POS and data layouts rely on grid patterns that can become dense on smaller widths

Risk areas:
- Several views include heavy inline styles and wide tables
- Modal forms are generally responsive, but some two-column field rows can feel tight on narrow devices

## 11. Current UI/UX Technical Debt

1. Mixed modal implementation patterns (global data API vs inline JS)
2. Repeated inline scripts in Blade files (Escape listeners duplicated)
3. Heavy inline styling in many views makes consistency harder
4. Typography not fully normalized (Lexend/Source Sans 3 vs Figtree/Noto/Sora remnants)
5. Some hover/animation behaviors are still stronger than needed for a strictly low-strain mode
6. Partial componentization: many repeated markup patterns are not extracted as Blade components

## 12. Recommended Next UI/UX Iteration Plan

Priority 1:
- Migrate all modals to `data-modal-open`/`data-modal-close` pattern
- Remove page-local modal scripts and inline hidden toggles
- Add focus trap + initial focus + focus restore to modal system

Priority 2:
- Normalize typography to one heading and one body family throughout
- Replace remaining inline view styles with utility classes or shared CSS classes
- Create shared Blade partials/components for:
  - Hero header
  - Filter bar
  - Empty state
  - Modal footer actions

Priority 3:
- Add a dedicated “low-eye-strain” token set switch or enforce softer defaults for all interactive states
- Build a UI regression checklist with viewport snapshots for key pages

## 13. Conclusion

The UI is currently in a good transitional state: mostly unified, clearly themed for pharmacy operations, and significantly improved from legacy baseline. The next major gain will come from full interaction-system unification (especially modals), typography cleanup, and reducing inline styling to improve maintainability and consistency.

