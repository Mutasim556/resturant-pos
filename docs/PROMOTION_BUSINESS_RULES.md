# Promotion & Discount Business Rules

**Task:** R003 | **Timezone:** `Europe/London` for schedules; `UTC` for stored timestamps.

## 1. Calculation Sequence
1. Base product + variant price (pence) + modifier charges + meal upgrades.
2. Item-level / category-level promotions (respecting priority & non-stackable default).
3. Order-level promotions (evaluated against configured min/max spend).
4. Manual cashier/supervisor discount (with mandatory reason & PIN if over cap).
5. Delivery / service charges (where applicable).
6. VAT allocation & final payable total (never negative; deterministic rounding).

## 2. Schedule & Boundary Rules
- **Start-inclusive, end-exclusive:** e.g. *October Special* `2027-10-04 10:00` to `2027-10-05 00:00` (`Europe/London`) ends at midnight at the close of 4 October.
- **BST Transitions:** Convert `Europe/London` local schedules to UTC explicitly; handle ambiguous/nonexistent DST times deterministically.
- **Lifecycle:** `Draft` → `Scheduled` → `Active` ↔ `Paused` → `Expired` → `Archived`. Redeemed versions are immutable.

## 3. Offline Behaviour
- **MODE B (LAN):** Evaluates approved versioned rules locally.
- **MODE C (Disconnected):** Cannot enforce global redemption limits; uses preallocated quotas or restricts globally capped promos. Completed offline discounts are never silently altered on sync.
