# Phase 05 — Policy Evidence Register (E01–E09)

**Date:** 2026-12-19

| Ref | Evidence Expected | Current Repository Reference | Status |
| :--- | :--- | :--- | :--- |
| `E01` | Current R064 gate report & blockers | `docs/PHASE_05_PRICING_GATE_REPORT.md` | Verified |
| `E02` | R064 technical & fixture results | `docs/tasks/R064_VERIFICATION_REPORT.md`, `tests/Feature/PricingParityGateR064Test.php` | Verified |
| `E03` | Coupon/quota/approval concurrency & offline evidence | `tests/Feature/OfflinePromotionR061Test.php`, `tests/Feature/ManualDiscountR060Test.php` | Verified (SQLite/Pest) |
| `E04` | R065 blocker report & status | `docs/tasks/R065_VERIFICATION_REPORT.md` (`BLOCKED`) | Verified |
| `E05` | Approved catalogue, pricing & scope evidence | `docs/menu/PRODUCT_CATALOGUE.csv` (4 Tacos `REQUIRES_VERIFICATION`) | `PENDING HUMAN APPROVAL` |
| `E06` | Business policy versions & decisions B01–B16 | `docs/phase05-approval/PHASE_05_BUSINESS_APPROVAL.md` | `PENDING HUMAN APPROVAL` |
| `E07` | Accountant evidence & approved policy versions A01–A08 | `docs/phase05-approval/PHASE_05_ACCOUNTANT_APPROVAL.md` | `PENDING HUMAN APPROVAL` |
| `E08` | Implementation/configuration mapping & activation authority | `docs/phase05-approval/PHASE_05_POLICY_CONFIGURATION_EXPORT.md` | `PENDING HUMAN APPROVAL` |
| `E09` | Post-approval parity, MySQL & browser evidence | — | `Not Run (Awaiting E06/E07)` |
