# R063 — Verification Report: Promotion Admin Wizard

**Status:** READY FOR REVIEW  
**Date:** 2026-12-19  
**Mode:** Antigravity Turbo Mode

---

## 1. Implementation Summary
- **Lifecycle & Versioning Endpoints (`PromotionController.php` & `Modules/Business/routes/web.php`):**
  - `POST /restaurant/pricing/promotions/{promotion}/publish` — validates version payload, marks version `is_immutable = true`, sets `status = 'active'` and `published_version_number`.
  - `POST /restaurant/pricing/promotions/{promotion}/pause` — transitions `active` -> `paused`.
  - `POST /restaurant/pricing/promotions/{promotion}/resume` — transitions `paused` -> `active`.
  - `POST /restaurant/pricing/promotions/{promotion}/revision` — creates a new mutable draft `RestaurantPromotionVersion` (`v+1`) while preserving immutable published versions.
  - RBAC enforced server-side (`403` for non-admin publish/pause/resume).

---

## 2. Verification Results
| Check | Command | Exit Code | Result |
| :--- | :--- | :---: | :--- |
| R063 Promotion Wizard & Lifecycle Suite | `php artisan test tests/Feature/PromotionWizardR063Test.php --compact` | `0` | **2 passed, 22 assertions** (`SNG-SAVE20` worked fixture, Fixtures A/B/E, publish/pause/resume/revision immutability, RBAC) |

---

## 3. Next Task
- **R064 — Pricing parity gate** (stopped after R063).
