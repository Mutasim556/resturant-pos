# UI Design System & Shared Component Architecture

**Task:** R010 | **Target:** WCAG 2.2 AA | **Locale:** `en-GB` (`GBP`, `DD/MM/YYYY`, `Europe/London`)

## 1. Shared Components Implemented
- `resources/js/components/shared/page-header.tsx` (`PageHeader`)
- `resources/js/components/shared/metric-card.tsx` (`MetricCard`, `MetricCardGrid` — `tabular-nums`, loading & unavailable states)
- `resources/js/components/shared/status-badge.tsx` (`StatusBadge` — icon + text + semantic tone, never colour alone)
- `resources/js/components/data-table/data-table.tsx` (`DataTable` — `10/25/50/100` page sizes, search, sort, loading/empty/error states)
- `resources/js/components/forms/searchable-select.tsx` (`SearchableSelect` — keyboard/search/clear)
- `resources/js/components/forms/monetary-input.tsx` (`MonetaryInput`, `formatGbpPence` — integer pence)
- `resources/js/components/dialogs/confirmation-dialog.tsx` (`ConfirmationDialog`)
- `resources/js/components/feedback/states.tsx` (`LoadingSkeleton`, `EmptyState`, `ErrorState`, `PermissionDenied`, `OfflineState`)

## 2. Operational Layout Standards
- **POS (`/restaurant/pos`, future):** Dedicated fullscreen layout (top header, left categories, centre product grid, right cart, pinned checkout footer).
- **KDS & CFD (future):** High-contrast KDS lanes (`New`, `Preparing`, `Ready`) with conspicuous allergy alerts; public collection board shows Order IDs only.
