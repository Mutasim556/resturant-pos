# R061 — Verification Report: Offline Promotion Policy

**Status:** READY FOR REVIEW  
**Date:** 2026-12-19  
**Mode:** Antigravity Turbo Mode

---

## 1. Implementation Summary
- **Database Migration:** `database/migrations/2026_12_19_000003_create_offline_promotion_tables.php` (`[Ran]`) creating `restaurant_offline_promotion_policies`, `restaurant_promotion_quota_grants`, and `restaurant_promotion_quota_events` (with unique `(business_id, idempotency_key)`).
- **Models:** `RestaurantOfflinePromotionPolicy`, `RestaurantPromotionQuotaGrant`, `RestaurantPromotionQuotaEvent`.
- **Backend Engine:** `Modules/Business/app/Services/OfflinePromotionPolicyEngine.php` implementing:
  - Connectivity classification (`ONLINE`, `WAN_OFFLINE_BRANCH_ONLINE`, `EDGE_OFFLINE_TERMINAL_ISOLATED`, `CONFIG_STALE_OR_UNTRUSTED`).
  - Fail-closed policy evaluation (missing policy, `ONLINE_ONLY` during outage, stale snapshot, version mismatch, customer verification required, expired/revoked/exhausted grant).
  - Transactional `lockForUpdate()` quota allocation (`allocateChildGrant`) and idempotent consumption (`consumeQuota`).
- **Controller & Routes:** `OfflinePromotionController.php` and `/restaurant/pricing/offline-promotions/*` routes in `Modules/Business/routes/web.php`.
- **Frontend UI:** `Modules/Business/resources/js/pages/Pricing/OfflinePromotions.tsx` with 4 `ColorfulMetricCard`s, 3 tabs (`Offline Policies`, `Quota Grants`, `Sync & Reconciliation`), and policy creation modal.

---

## 2. Verification Results
| Check | Command | Exit Code | Result |
| :--- | :--- | :---: | :--- |
| R061 Offline Promotion Suite | `php artisan test tests/Feature/OfflinePromotionR061Test.php --compact` | `0` | **2 passed, 11 assertions** (Fixtures A, B, C, E, F, G, H, K) |

---

## 3. Next Task
- **R062 — Discount allocation and refund basis** (stopped after R061).
