# Phase 05 — Policy & Configuration Export

**Date:** 2026-12-19  
**Purpose:** Scoped export of current repository configuration for Business Owner & Accountant review.

## 1. Menu & Catalogue
- **Categories / Products:** 19 categories, 64 products (60 with confirmed reference prices, 4 Tacos `REQUIRES_VERIFICATION` per `docs/menu/PRODUCT_CATALOGUE.csv`) — **Classification:** `Draft — awaiting human approval`.
- **Allergens:** 6 verified matrix rows; no unverified `VERIFIED_ABSENCE` claims — **Classification:** `Previously approved — evidence verified` (R002).

## 2. Promotions, Stacking & Coupons
- **Default Combination Policy:** `NON_STACKABLE` (`PromotionStackingEngine.php`) — **Classification:** `Draft — awaiting human approval`.
- **Worked Fixture (`SNG-SAVE20` / `SAVE20`):** 20% off, £30–£100 spend, £10 cap — **Classification:** `Synthetic test data`.

## 3. Manual Discounts & Supervisor Approval
- **Fail-Closed Policy:** Missing active policy disables manual discounts (`ManualDiscountEngine.php`) — **Classification:** `Draft — awaiting human approval`.
- **Illustrative Limits (10% / £5 cashier, 25% / £20 supervisor, 5m expiry):** — **Classification:** `Synthetic test data`.

## 4. Offline Promotion & Quota Authority
- **Default Offline Mode:** `ONLINE_ONLY` (fail closed if no active offline policy) — **Classification:** `Draft — awaiting human approval`.
- **Quota Grants (100 global, 40/30 branch, 10 device):** — **Classification:** `Synthetic test data`.

## 5. VAT & Allocation
- **VAT Registration & Product Classifications:** — **Classification:** `Missing or unresolved` (`UNRESOLVED` returns `null` net/VAT).
- **Largest-Remainder Allocation & `half_up` Rounding:** — **Classification:** `Draft — awaiting human approval` (arithmetic verified on synthetic fixtures).
