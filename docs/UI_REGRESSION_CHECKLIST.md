## UI Regression Checklist

Use this checklist after UI/UX changes to ensure the PharmaSoft dashboard shell and key flows remain visually consistent and low-strain.

- **Viewports to test**
  - 320×640 (small phone)
  - 768×1024 (tablet / small laptop)
  - 1280×800 and 1440×900 (desktop)

- **Core shell**
  - Load `/dashboard`, `/medicines`, `/inventory/batches`, `/purchases`, `/reports`, `/modules/configuration`, `/admin/users`, `/admin/pharmacies`.
  - Verify sidebar links, active state, and logout button render correctly at all widths.
  - Confirm `x-page-hero` header, metrics strip, and section cards render without overflow or overlap.

- **Tables & filters**
  - On `medicines`, `inventory/batches`, `purchases`, `admin/pos-queue`, `admin/audit-logs`, check:
    - Filter bars (search + chips) wrap cleanly on small widths.
    - Tables have no horizontal scroll on desktop and only expected scroll on mobile.
    - `table-animated` rows do not jitter or cause layout shift when hovering.

- **Modals**
  - Trigger modals from `medicines`, `inventory/batches`, `modules/contacts`, `modules/notifications`, `modules/vendor-chat`, `admin/pharmacies`, `purchases.show`.
  - Check:
    - Open buttons have `aria-controls` and toggle `aria-expanded`.
    - Focus moves into the modal and is trapped with Tab/Shift+Tab.
    - Escape and overlay click close the modal and return focus to the opener.

- **Empty states & alerts**
  - Force “no data” conditions on `medicines`, `inventory/batches`, `purchases`, `suppliers.ledger`, `reports`, `admin/pos-queue`.
  - Confirm `x-empty-state` renders icon, title, hint, and optional action button with consistent spacing.
  - Verify flash messages and `alert-banner` colors are legible and not overly saturated.

- **Login & non-shell pages**
  - `/login`, `/install`, `/sales/{sale}/receipt`:
    - Typography matches body font (Source Sans 3) and heading font (Lexend).
    - Layout is centered and readable on small phones.
    - Error banners remain within card width and don’t obscure fields.

- **Low-eye-strain & motion**
  - Scan all key pages for:
    - Backgrounds using `var(--clr-bg)` / `var(--clr-surface)` without harsh contrasts.
    - Hover effects that adjust color/shadow without large scale transforms.
    - `prefers-reduced-motion` respected (no long-running animations when enabled).

- **Accessibility spot-check**
  - Navigate key pages via keyboard only:
    - Tab order follows visual order.
    - All interactive elements have visible focus styles.
  - Run a quick contrast check on primary text, muted text, and pill/badge labels.

