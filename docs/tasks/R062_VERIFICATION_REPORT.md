# R062 — Verification Report: Discount Allocation and Refund Basis

**Status:** READY FOR REVIEW  
**Date:** 2026-12-19  
**Mode:** Antigravity Turbo Mode

---

## 1. Implementation Summary
- **Discount Allocation Engine:** `Modules/Business/app/Services/DiscountAllocationEngine.php` implementing:
  - Deterministic largest-remainder integer-pence allocation (`allocateLargestRemainder`) with ascending stable ID tie-breaking (input-order invariant).
  - Quantity & unit-level partitioning (`partitionUnits`) preserving exact per-unit values (e.g., `[99, 100, 100]` for `299p` across 3 units).
  - UK VAT calculation (`calculateVatFromGross`: `G * r / (10000 + r)` with `half_up` rounding) supporting `STANDARD`, `REDUCED`, `ZERO`, `EXEMPT`, `OUTSIDE_SCOPE`, and `UNRESOLVED` (never `0`).
  - Immutable financial snapshot builder (`buildSnapshot`) tracking automatic and manual discounts separately.
- **Refund Basis Service:** `Modules/Business/app/Services/RefundBasisService.php` calculating full, partial, and repeated unit-level refund bases from immutable snapshots without touching current catalogue prices, enforcing remaining paid authority and quantity bounds.
- **TypeScript Parity:** `resources/js/lib/pricing/allocation.ts` mirroring `allocateLargestRemainder` and `partitionUnits`.

---

## 2. Verification Results
| Check | Command | Exit Code | Result |
| :--- | :--- | :---: | :--- |
| R062 Allocation & Refund Basis Suite | `php artisan test tests/Feature/DiscountAllocationR062Test.php --compact` | `0` | **3 passed, 29 assertions** (Fixtures A–N) |

---

## 3. Next Task
- **R063 — Promotion admin wizard** (stopped after R062).
