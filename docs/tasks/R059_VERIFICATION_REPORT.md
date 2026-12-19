# R059 — Verification Report: Promotion Stacking and Precedence

**Status:** READY FOR REVIEW  
**Date:** 2026-12-19  
**Mode:** TURBO / AUTONOMOUS EXECUTION

---

## 1. Summary of Implementation
- **Database Migration:** `database/migrations/2026_12_19_000001_add_stacking_fields_to_restaurant_promotion_versions_table.php` (`[Ran]`) adding `combination_policy` (default `NON_STACKABLE`), `discount_basis` (default `REMAINING_ELIGIBLE`), `compatible_promotion_ids`, `compatible_group_keys`, and `stacking_group`.
- **Backend Engine:** `Modules/Business/app/Services/PromotionStackingEngine.php` implementing bounded deterministic combination search (`MAX_CANDIDATE_POOL = 20`, `MAX_COMBINATION_SIZE = 5`), reciprocal compatibility, `ORIGINAL_ELIGIBLE` & `REMAINING_ELIGIBLE` bases, integer-pence `half_up` rounding, discount caps, floor protection, coupon validation, and priority/stable-ID tie-breaking.
- **TypeScript Parity Engine:** `resources/js/lib/pricing/stacking.ts` mirroring the exact PHP deterministic algorithm.
- **Validation & Controllers:** Updated `PromotionRuleValidator.php`, `PromotionController.php`, `PricingSimulatorController.php` (`POST /restaurant/pricing/simulator/stacking`), and `Modules/Business/routes/web.php`.
- **Frontend UI:** Updated `PromotionWorkspace.tsx` (Step 5 — Limits & Priority with combination policy, discount basis, searchable reciprocal compatible promotions, application-order explanation, and conflict warnings) and `Promotions.tsx` (stacking status, priority, discount basis).

---

## 2. Verification Results
| Check | Command | Exit Code | Result |
| :--- | :--- | :---: | :--- |
| R059 Stacking Suite | `php artisan test tests/Feature/PromotionStackingR059Test.php --compact` | `0` | **10 passed, 38 assertions** (Scenarios A–H, permutation invariance, modifier exclusion, controller persistence, simulator draft preview isolation) |
| Existing Pricing/Promo Regression | `php artisan test tests/Feature/PricingContractR046Test.php tests/Feature/PromotionSchemaR049Test.php tests/Feature/PromotionCapR053Test.php tests/Feature/PromotionScheduleR054Test.php tests/Feature/PromotionContextR058Test.php --compact` | `0` | **13 passed, 157 assertions** |
| Vite Production Build | `npm.cmd run build` | `0` | Built in `4.12s` |
| TypeScript Check | `npm.cmd run types:check` | `1` | 0 errors in R059 files; pre-existing Inertia v3 resolver type mismatch in `resources/js/app.tsx(14,5)` |

---

## 3. Next Task
- **R060 — Manual Discounts and Supervisor Approval** (stopped after R059 as instructed).
