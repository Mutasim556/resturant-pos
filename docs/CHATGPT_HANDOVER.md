# Restaurant POS & Administration System — Cross-Session Handover

> **Purpose:** Permanent cross-session, cross-account, and cross-device handover document for continuing development of the Restaurant POS and Administration System without losing project context.
> **Maintenance Rule:** Update this file after every approved development task and every significant architectural correction. Never include passwords, tokens, private keys, environment secrets, or confidential production data.

---

## 1. Project Overview
A production-grade, UK-focused, offline-first, multi-counter **Restaurant POS and Administration System**.
This is a **private restaurant POS and administration application** — there are no SaaS subscriptions, subscription billing, subscription packages, feature entitlements, artificial resource limits, or SaaS SuperAdmin functionality.

---

## 2. Approved Technology Stack
- **Backend:** Laravel (PHP 8.5.12), Pest PHP for automated testing
- **Frontend:** Inertia.js, React, TypeScript, Tailwind CSS
- **Database:** MySQL (8.4.x)
- **Motion / UI:** Shared `motion/react` global motion architecture, Lucide icons, Tendly-inspired design system
- **Modular Structure:** `Modules/Business` (with `nwidart/laravel-modules` / modular Laravel conventions)

---

## 3. Approved Architecture
- **Single Codebase, Dual Deployment Modes:** One Laravel + React codebase serves both **Cloud Administration** (`RESTAURANT_NODE_MODE=cloud`) and **Branch-Local Servers** (`RESTAURANT_NODE_MODE=branch_local`), controlled strictly via trusted server configuration (`config/restaurant-node.php`), never via frontend/query/cookie/header overrides.
- **Branch-Local Operational Authority:** All billing counters within a branch communicate with the branch's local Laravel + MySQL server over LAN. POS terminals are browser-based React/Inertia clients and never connect directly to MySQL.
- **Modular Domain Isolation:** Core administration, RBAC, branch access, counters, devices, settings, audit, node infrastructure, trust/time, and sync contracts live in `Modules/Business`.

---

## 4. Current Development Phase
- **Phase 01 (Foundation & Shell):** Completed & Approved (`R001`–`R010.2`)
- **Phase 02 (Administration Foundation):** Implemented & Verified (`R011`–`R020`)
- **Phase 03 (Offline-First & Synchronisation Infrastructure):** In Progress (`R021`–`R023` implemented & verified; `R024` is next)

---

## 5. Last Human-Approved Task
- **R011.3** (and **R001–R011, R008.1, R010.1, R010.2, R011.1, R011.2, R011.3**) are marked `APPROVED` in `docs/DEVELOPMENT_PROGRESS.md` and `docs/TASK_STATUS.json`.
- **R012–R023** are implemented, tested, and marked `READY FOR REVIEW` (awaiting formal human sign-off in `TASK_STATUS.json` if not yet flipped).

---

## 6. Most Recently Implemented Task
- **R035 — Modifier Groups Management**
  - Implemented `restaurant_modifier_groups`, `restaurant_product_modifier_groups`, `restaurant_variant_modifier_groups` (`2026_12_15_000004_create_modifier_groups_tables`), `RestaurantModifierGroup`, `ModifierGroupService`, `ModifierGroupController`, `ModifierGroups/Index.tsx`, and `Modifier Groups` sidebar link.
  - Recorded `TURBO MODE ENABLED` in `AGENTS.md`.
  - Verified with `ModifierGroupTest` + catalogue suites (`4 passed, 27 assertions`), `npm.cmd run build` (`4.13s`), and `docs/tasks/R035_VERIFICATION_REPORT.md`.

---

## 7. Current Task Status
- **R035:** `READY FOR REVIEW`
- **No active task in progress** — ready to begin `R036` (Turbo Mode).

---

## 8. Next Exact Roadmap Task
- **R036 — Modifier Options & Individual Option Pricing**

---

## 9. Completed Modules and Actual Verification Status
| Task | Module / Scope | Status | Verification Evidence |
| :--- | :--- | :--- | :--- |
| R001–R010.2 | Discovery, SRS, ADRs, UK Compliance, Laravel/MySQL/Module Setup, Shell & Auth UI | `APPROVED` | `docs/tasks/R001`–`R010.2_VERIFICATION_REPORT.md` |
| R011–R011.3 | Business Profile, Tendly Theme, Global Motion, Animated Logout | `APPROVED` | `docs/tasks/R011`–`R011.3_VERIFICATION_REPORT.md` |
| R012 | Branch Management + ColorfulMetricCard + BranchCard | `READY FOR REVIEW` | `docs/tasks/R012_VERIFICATION_REPORT.md` |
| R012.1 | Administrator Account Database Seeder (`AdminUserSeeder`) | `READY FOR REVIEW` | `AdminUserSeederTest` (8/8), `R012.1_ADMIN_SEEDER_VERIFICATION_REPORT.md` |
| R013 | Staff & Employee Management Foundation | `READY FOR REVIEW` | `EmployeeManagementTest` (8/8), `R013_VERIFICATION_REPORT.md` |
| R014 | Complete Roles & Permissions Management (Native Relational RBAC) | `READY FOR REVIEW` | `RolePermissionTest` (6/6), `R014_VERIFICATION_REPORT.md` |
| R015 | Employee Branch Assignments & Branch-Level Access Control | `READY FOR REVIEW` | `BranchAssignmentTest` (5/5), `R015_VERIFICATION_REPORT.md` |
| R016 | Billing Counter Management | `READY FOR REVIEW` | `BillingCounterTest` (5/5), `R016_VERIFICATION_REPORT.md` |
| R017 | Device Registration, Secure Pairing & Device Management | `READY FOR REVIEW` | `DeviceRegistrationTest` (3/3), `R017_VERIFICATION_REPORT.md` |
| R018 | Restaurant Operational Settings & Configuration Management | `READY FOR REVIEW` | `RestaurantSettingsTest` (3/3), `R018_VERIFICATION_REPORT.md` |
| R019 | Central Audit Logs, Activity History & Security Monitoring | `READY FOR REVIEW` | `AuditLogTest` (3/3), `R019_VERIFICATION_REPORT.md` |
| R020 | Phase 02 Integration, Security Review & Final Verification | `READY FOR REVIEW` | `R020_VERIFICATION_REPORT.md` |
| R021 | Offline-First Architecture & Branch Local Server Foundation | `READY FOR REVIEW` | `NodeInfrastructureTest` (4/4), `R021_VERIFICATION_REPORT.md` |
| R022 | Device Trust, Server Identity, Credential Security & Trusted Time | `READY FOR REVIEW` | `DeviceTrustAndTimeTest` (3/3), `R022_VERIFICATION_REPORT.md` |
| R023 | Synchronisation Contracts, Event Architecture & Communication Protocol | `READY FOR REVIEW` | `SyncContractTest` (4/4), `R023_VERIFICATION_REPORT.md` |

---

## 10. Outstanding Modules
- **R024+:** Transactional outbox, inbox/idempotency, sync transport, configuration replication, menu/catalogue management, POS order processing, payments, cashier shifts, kitchen display (KDS), reporting, and hardware peripheral integration.

---

## 11. Current Database Architecture
- **20 migrations applied (`[Ran]` in batches 1–10)**, including:
  - Core Laravel tables (`users` with `is_admin` & `status`, `cache`, `jobs`)
  - Business & Branch tables (`businesses`, `branches`)
  - Employees (`employees`, `branch_employee`, `employee_branch_assignments`)
  - RBAC (`roles`, `permissions`, `role_has_permissions`, `user_has_roles`, `rbac_audit_logs`)
  - Counters (`billing_counters`, `employee_counter_assignments`)
  - Devices (`devices`, `device_registrations`, `device_credentials`)
  - Settings & Audit (`restaurant_settings`, `audit_events`)
  - Trust & Time (`server_nodes`, `node_credentials`, `request_sequences`, `time_observations`)
- Globally unique ULID/UUID identifiers are used for distributed business entities.

---

## 12. Important Implemented Routes
- `/login`, `/dashboard`
- `/restaurant/business` (Business Profile)
- `/restaurant/branches` (Branch Management)
- `/restaurant/employees` (Employee Management)
- `/restaurant/roles` (Roles & Permissions)
- `/restaurant/branch-assignments` (Employee Branch Assignments)
- `/restaurant/counters` (Billing Counters)
- `/restaurant/devices` & `/device/*` (Device Registration & Pairing)
- `/restaurant/settings` (Restaurant Operational Settings)
- `/restaurant/audit-logs` (Audit Logs & CSV Export)
- `/restaurant/infrastructure` (Server Infrastructure & Readiness)

---

## 13. Existing Backend Services
- `EmployeeManagementService`, `EmployeePhotoService`
- `PermissionRegistry`, `EffectivePermissionService`, `RoleManagementService`
- `EffectiveBranchAccessService`, `BranchAssignmentService`
- `BillingCounterService`
- `DeviceRegistrationService`
- `SettingsRegistry`, `EffectiveSettingsService`
- `AuditRedactionService`, `AuditService`
- `NodeCapabilityService`, `DeploymentReadinessService`
- `NodeTrustService`, `RequestSequenceService`, `TrustedTimeService`
- `SyncEntityRegistry`, `SyncEventRegistry`, `SyncEventValidator`, `SyncCursor`, `SyncRetryPolicy`

---

## 14. Existing Shared Frontend Components
- `ColorfulMetricCard` (`resources/js/components/shared/colorful-metric-card.tsx`)
- `AnimatedEntityCard`, `EntityCardHeader`, `EntityStatusSwitch`, `EntityCardActions`, `AnimatedStatusIndicator`
- `DataTable`, `PageHeader`, `WorkspaceDialog`, `FormWizard`, `EmptyState`, `AnimatedNumber`
- Domain cards & workspaces: `BranchCard`, `EmployeeCard`, `EmployeeFormWorkspace`, `RoleCard`, `RoleFormWorkspace`, `AssignBranchWorkspace`, `CounterCard`, `CounterFormWorkspace`, `DeviceCard`, `DeviceFormWorkspace`

---

## 15. Approved UI Design Standards
- **Tendly-inspired Restaurant Design System:**
  - Forest-green sidebar with sliding active-menu indicator
  - Warm cream main application background
  - Modern geometric typography
  - Colourful gradient summary metric cards (`ColorfulMetricCard`)
  - Premium gradient entity-card headers with decorative translucent circles and coordinated pastel icons
  - Rounded pill-shaped buttons, searchable selectors, multi-step `FormWizard` workspaces, and `EmptyState` illustrations

---

## 16. Approved Light and Dark Palettes
- Dedicated light and dark mode palettes across all semantic tokens, `ColorfulMetricCard` (9 semantic gradient variants), and `AnimatedEntityCard` (8 light/dark palettes).
- Circular light/dark theme reveal transition.

---

## 17. Permanent Animation Requirements
- Inherit the global `motion/react` architecture:
  - Sliding sidebar active-menu indicator
  - Smooth Inertia page transitions
  - Animated metric numbers (`AnimatedNumber`)
  - Staggered card entrance, smooth card hover, layout repositioning
  - Animated segmented tabs, card/table view switching, status switches, confirmation dialogs, and floating notifications
  - Respect `prefers-reduced-motion`
  - Preserve animated login and logout interfaces

---

## 18. Existing Security Architecture
- **RBAC:** Native relational RBAC (`roles`, `permissions`, `role_has_permissions`, `user_has_roles`) with `PermissionRegistry` and Laravel Policies (`BusinessPolicy`, `BranchPolicy`, `EmployeePolicy`, `BranchAssignmentPolicy`, `BillingCounterPolicy`, `DevicePolicy`, `SettingsPolicy`, `AuditPolicy`).
- **Branch Access:** Enforced via `EffectiveBranchAccessService` and backend policies (never frontend-only).
- **Device & Node Trust:** Hashed credentials (no plaintext bearer secrets stored), key rotation, expiry, revocation, monotonic `RequestSequenceService` replay protection, and `TrustedTimeService` clock-skew detection.
- **Audit & Redaction:** Append-only `audit_events` with `AuditRedactionService` and CSV formula-injection protection.

---

## 19. Offline-First Architecture
- **Node Modes:** `cloud` vs `branch_local` via `config/restaurant-node.php` and `NodeCapabilityService`.
- **Sync Contracts (R023):** Explicit entity ownership (`CLOUD_OWNED`, `BRANCH_OWNED`, `DEVICE_OWNED`, `DERIVED`, `LOCAL_ONLY`, `NOT_SYNCHRONISED`), versioned event envelopes, cursor semantics, dependency ordering, retry policies, and conflict preservation.
- **Readiness CLI:** `php artisan restaurant:node-check` and `php artisan restaurant:trust-check`.

---

## 20. Important Architectural Decisions
- **Native Relational RBAC** selected over third-party permission packages for tight business/branch scoping.
- **Single Laravel + React Codebase** for both Cloud and Branch-Local deployments.
- **No direct MySQL access** from POS terminals; all terminals communicate over LAN/HTTPS with the branch-local Laravel server.
- **No SaaS multi-tenancy billing/subscriptions.**

---

## 21. Known Defects and Blockers
- None blocking `R024`.
- Note: `AGENTS.md` was missing at the repository root and has been created alongside this handover document.

---

## 22. Latest Test Results
- **Command:** `php artisan test` across all 11 feature suites (`AdminUserSeederTest`, `EmployeeManagementTest`, `RolePermissionTest`, `BranchAssignmentTest`, `BillingCounterTest`, `DeviceRegistrationTest`, `RestaurantSettingsTest`, `AuditLogTest`, `NodeInfrastructureTest`, `DeviceTrustAndTimeTest`, `SyncContractTest`)
- **Result:** **52 passed, 217 assertions** in `4.858s` (0 failures, 0 skipped)
- **Migrations:** `php artisan migrate:status` — **20/20 migrations `[Ran]`**
- **Browser Check:** `http://127.0.0.1:8000/restaurant/infrastructure` verified `200 OK`, 0 console errors, 0 failed network requests.

---

## 23. Relevant Verification Report Paths
- `docs/tasks/R020_VERIFICATION_REPORT.md` (Phase 02 Final Verification)
- `docs/tasks/R021_VERIFICATION_REPORT.md` (Offline-First & Local Server Foundation)
- `docs/tasks/R022_VERIFICATION_REPORT.md` (Device Trust & Trusted Time)
- `docs/tasks/R023_VERIFICATION_REPORT.md` (Synchronisation Contracts)
- `docs/SYNC_SEQUENCE_DIAGRAMS.md`

---

## 24. Unresolved Dependencies
- `R024` (Transactional Outbox) depends on `R023` (Sync Contracts) — **satisfied**.
- Formal human sign-off (`APPROVED`) for `R012`–`R023` in `docs/TASK_STATUS.json` when ready.

---

## 25. Strict Scope Restrictions
- **No SaaS features:** Never introduce subscriptions, billing plans, feature entitlements, or SaaS SuperAdmin.
- **One task at a time:** Work ONLY on the approved roadmap task (`R024` next). Do not silently renumber or reorder `docs/RESTAURANT_ROADMAP.txt`.
- **No secrets in docs/code:** Never commit `.env`, passwords, tokens, or private keys.
- **Never run destructive DB commands:** Do not run `migrate:fresh`, `migrate:reset`, or `db:wipe`.

---

## 26. Required Next Implementation Actions
1. Review and approve `docs/CHATGPT_HANDOVER.md` (and `R012`–`R023` if desired).
2. When ready to proceed, start **R024 — Transactional Outbox**:
   - Design and implement the transactional outbox table and service so domain entity mutations and sync events commit atomically with ULID/UUID uniqueness and crash recovery.
   - Ensure failed transactions leave zero orphan outbox events.
   - Write Pest feature tests, run `php artisan test`, and update `docs/CHATGPT_HANDOVER.md` and `docs/DEVELOPMENT_PROGRESS.md`.


---

## Latest Update (2026-12-17) — R044–R048 Completed
- **Current Task Completed:** `R048 — Exact VAT Calculation Engine, Gross/Net Reconciliation, Mixed-Rate Meals, Charges, Refund Basis and Continuous ChatGPT Handover`
- **Next Exact Roadmap Task:** `R049 — Promotion Schema and Architecture`
- **Key Implemented Modules (R044–R048):**
  - `R044` Menu Import & Publishing (`/restaurant/menu-import`): PDF/CSV extraction (`smalot/pdfparser`), missing price flagging, atomic snapshot publication, protected rollback.
  - `R045` Nutrition & PPDS Labelling (`/restaurant/food-safety/nutrition`): UK applicability, exact kcal calculation, food classification (`non_prepacked`, `ppds`, `prepacked`), allergen-emphasised PPDS labels.
  - `R046 / R046.1 / R046.2` Central Pricing Contract & Simulator (`/restaurant/pricing/simulator`): Integer-pence engine (`MoneyPence`, `PricingContractEngine`, `money.ts`, `engine.ts`), shared JSON parity fixtures (`tests/Fixtures/Pricing/parity_vectors.json`), `PriceBreakdownWorkspace`.
  - `R047 / R047.1` UK VAT Policy & Management (`/restaurant/pricing/vat`): `TaxPolicyResolver`, effective-dated rates (basis points), `TaxClassificationWorkspace` (no unsafe zero-rating defaults), 3-panel Tax Policy Simulator.
  - `R048` Exact VAT Calculation Engine (`VATCalculationService.php`, `vat.ts`, `tests/Fixtures/Pricing/vat_parity_vectors.json`): Inclusive gross/net/VAT reconciliation, largest-remainder deterministic penny allocation, partial/final refund calculation, and `unknown` treatment blocking.
- **Latest Automated Test Results:**
  - `php artisan test tests/Feature/VatCalculationR048Test.php`: 3 passed, 34 assertions.
  - `php artisan test tests/Feature/VatPolicyR047Test.php`: 4 passed, 11 assertions.
  - `php artisan test tests/Feature/PricingContractR046Test.php`: 3 passed, 25 assertions.
  - `npm.cmd run build`: Succeeded in `4.84s`.

- **R044.1 Spice N Grill Menu Import Completed (2026-12-17):**
  - Batch UID: `01MA187B72CTNMZ091HDZDRCZZ` (`Spice N Grill Southampton Menu (R044.1)`).
  - Source: `imports/spice-n-grill/SPICE_N_GRILL_MENU_CANDIDATES.json` & `imports/spice-n-grill/spice-n-grill-menu-SOTON.pdf`.
  - Reconciliation: 17 categories created, 64 products created + 1 matched (`Grilled Wings`), 46 variants created, 14 modifier groups created, 72 modifier options created, 4 missing taco prices flagged (`Lamb Donner Tacos`, `Chicken Doner Tacos`, `Mixed Donner Tacos`, `Messy Tacos` — kept `null`, never `£0.00`).
  - Next exact roadmap task: `R049 — Promotion Schema and Architecture`.

- **SIDEBAR-UI-FIX Completed (2026-12-17):**
  - Updated `resources/js/components/nav-main.tsx` to single-group accordion (`openGroupId: string | null`) so only one navigation group remains expanded at a time, automatically expanding the active route's parent group.
  - Updated `resources/js/components/app-sidebar.tsx` with consistent Lucide icons (`LayoutDashboard`, `FileUp`, `BookOpen`, `ClipboardCheck`, `Calculator`, `Percent`, etc.).

- **PRICING-DATA-FIX Completed (2026-12-17):**
  - Updated `PricingSimulatorController.php` and `Simulator.tsx` so any product with `variants.length > 0` resolves its variant prices regardless of `product_type`, and replaced generic `Price Not Configured` with `Variant Price Missing` / `Selling Price Missing` (never `£0.00`).

- **R044.2 Completed (2026-12-17):**
  - Updated `MenuImportPublicationService::applyToDraftCatalogue()` and `MenuImportWorkspace.tsx` to support selective draft application (`partially_applied_to_draft`), applying all valid candidates while keeping the 4 unpriced tacos in staging.

- **R044.3 Completed (2026-12-17):**
  - Added `SpiceNGrillImportService::activateEligibleDrafts()` and activated `60` eligible priced `SNG-%` products (`total_active: 63`, `total_draft: 4` for the 4 unpriced tacos).
  - Verified `Chicken Donner`, `Lamb Donner`, and `Mixed Donner` each have `Large` variant at `949` pence (`£9.49`).

- **R049 Completed (2026-12-17):**
  - Created `restaurant_promotions` and `restaurant_promotion_versions` tables (`2026_12_17_000016_create_promotion_schema_tables.php`).
  - Implemented `PromotionRuleValidator.php`, `PromotionController.php`, `/restaurant/pricing/promotions` routes, `Promotions.tsx`, and 7-step `PromotionWorkspace.tsx`.
  - Next exact roadmap task: `R050 — Product and Variant Discounts`.

- **R050 Completed (2026-12-17):**
  - Implemented `ProductDiscountEvaluator.php` & `resources/js/lib/pricing/productDiscount.ts` with shared parity fixtures (`tests/Fixtures/Pricing/product_discount_vectors.json`).
  - Supports simple/variable product targets, variant exclusions, target deduplication, `base_only` / `include_all_paid` / `include_selected` / `exclude_selected` modifier eligibility, non-negative line total invariant, and `UNSUPPORTED_CAPABILITY` rejection for R051–R057 conditions.
  - Next exact roadmap task: `R051 — Category Discounts`.

- **R050.1 Completed (2026-12-17):**
  - Upgraded `PromotionWorkspace.tsx` (`1360px` 3-column layout, `240px` left step nav with full readable labels, 4 colourful promotion type cards, persistent `310px` right `Promotion Summary` with violet reward card & emerald live preview, and persistent `Save Draft` button on every step).

- **R051 Completed (2026-12-17):**
  - Implemented `CategoryDiscountEvaluator.php` & `resources/js/lib/pricing/categoryDiscount.ts` with shared parity fixtures (`tests/Fixtures/Pricing/category_discount_vectors.json`).
  - Supports single/multiple category targeting, cycle-safe descendant inheritance (`include_descendants`), explicit category/product/variant exclusions, and duplicate category reward prevention (each line discounted at most once).
  - Next exact roadmap task: `R052 — Order Discounts and Thresholds`.

- **R051.1 Completed (2026-12-17):**
  - Removed the hardcoded `949` (`£7.59` from `£9.49`) preview in `PromotionWorkspace.tsx`; now displays `No Targets Selected / Select Products or Categories to Preview` when 0 targets are selected, and computes live previews from actual selected product/variant prices.
  - Upgraded Step 2 to a dynamic target editor: searchable product cards with SKU, category, variant count, and real prices for Product Promotions; searchable category selector for Category Promotions.

- **R052 Completed (2026-12-17):**
  - Implemented `OrderDiscountEvaluator.php` & `resources/js/lib/pricing/orderDiscount.ts` with shared parity fixtures (`tests/Fixtures/Pricing/order_discount_vectors.json`).
  - Separates `original_basket_subtotal_pence`, `qualifying_amount_pence` (`entire_basket` vs `eligible_subtotal`), and `discountable_amount_pence`.
  - Enforces inclusive spend/quantity boundaries, once-per-order fixed rewards, non-negative line/basket totals, and `UNSUPPORTED_CAPABILITY` rejection for R053 caps.
  - Next exact roadmap task: `R053 — Discount Caps`.


---

## R053 — Discount Caps & Deterministic Reward Limitation (Completed)
- **Backend:** [PromotionCapEvaluator.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/app/Services/PromotionCapEvaluator.php) (`Modules\Business\Services\PromotionCapEvaluator`)
  - Supports `max_discount_pence` (`null` = unlimited, `0` = zero reward), `max_effective_percentage_bps` (`0..10000`, conservative floor), `max_discounted_quantity` (`cheapest_first` default or `highest_price_first`), non-negative financial safety invariant, and `UNSUPPORTED_CAPABILITY` rejection for R054+ features.
- **Frontend Parity:** [promotionCap.ts](file:///e:/xampp/htdocs/resturant-pos/resources/js/lib/pricing/promotionCap.ts) (`evaluatePromotionCaps`)
- **Shared Parity Vectors & Tests:** [promotion_cap_vectors.json](file:///e:/xampp/htdocs/resturant-pos/tests/Fixtures/Pricing/promotion_cap_vectors.json), [PromotionCapR053Test.php](file:///e:/xampp/htdocs/resturant-pos/tests/Feature/PromotionCapR053Test.php) (2 tests, 58 assertions passed).
- **Next Exact Roadmap Task:** `R054 — Scheduled Offers`


---

## R054 — Scheduled Promotions, One-Time Date/Time Windows & UK DST Protection (Completed)
- **Backend Services:**
  - [LocalScheduleTimeResolver.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/app/Services/LocalScheduleTimeResolver.php): IANA timezone resolution (`Europe/London`), explicit detection of nonexistent spring-forward DST times (`2027-03-28 01:30` -> `missing_dst_time`) and repeated autumn-back DST times (`2027-10-31 01:30` -> `ambiguous_dst_time` requiring `first`/`second` occurrence).
  - [PromotionScheduleValidator.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/app/Services/PromotionScheduleValidator.php): Validates `no_time_restriction` and `fixed_date_time_window` (including `whole_day`), rejects `recurring` as `UNSUPPORTED_CAPABILITY` until R055, and computes exact UTC elapsed duration.
  - [PromotionScheduleStatusResolver.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/app/Services/PromotionScheduleStatusResolver.php): Enforces `Start <= evaluation_instant < End` (start-inclusive, end-exclusive) and `TRUSTED_TIME_UNAVAILABLE` blocking.
  - [PromotionScheduleEvaluator.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/app/Services/PromotionScheduleEvaluator.php): Integrates schedule evaluation with R052 thresholds, R053 caps, and administrative lifecycle separation (`draft`/`paused` vs `published`).
- **Frontend Parity:** [promotionSchedule.ts](file:///e:/xampp/htdocs/resturant-pos/resources/js/lib/pricing/promotionSchedule.ts) (`resolveLocalScheduleTime`, `evaluateScheduledPromotion` — browser-timezone independent via `Intl.DateTimeFormat`).
- **Shared Parity Vectors & Tests:** [promotion_schedule_vectors.json](file:///e:/xampp/htdocs/resturant-pos/tests/Fixtures/Pricing/promotion_schedule_vectors.json), [PromotionScheduleR054Test.php](file:///e:/xampp/htdocs/resturant-pos/tests/Feature/PromotionScheduleR054Test.php) (3 tests, 50 assertions passed).
- **Next Exact Roadmap Task:** `R055 — Recurring Offers and Happy Hours`


---

## R055 — Recurring Promotions, Daily Happy Hours, Weekly Schedules & Holiday Exceptions (Completed)
- **Backend Services:**
  - [RecurringScheduleValidator.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/app/Services/RecurringScheduleValidator.php): Validates `daily`, `selected_weekdays` (ISO 1..7, non-empty), `holiday_only`, `all_day`, multiple windows, `ends_following_day`, and effective date ranges.
  - [HolidayCalendarResolver.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/app/Services/HolidayCalendarResolver.php): Versioned holiday calendar lookup with explicit `CALENDAR_COVERAGE_UNAVAILABLE` protection.
  - [RecurringScheduleOccurrenceResolver.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/app/Services/RecurringScheduleOccurrenceResolver.php): Resolves anchor-date occurrences with special date overrides, DST missing/repeated policies, all-day DST durations (23h/25h), and effective-date clipping.
  - [RecurringPromotionEvaluator.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/app/Services/RecurringPromotionEvaluator.php): Deterministic precedence (trusted time → validation → actual-date blackout → yesterday/today union → lifecycle separation → R052/R053 caps).
  - [NextPromotionOccurrenceResolver.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/app/Services/NextPromotionOccurrenceResolver.php): Bounded next-occurrence resolver.
- **Frontend Parity:** [recurringSchedule.ts](file:///e:/xampp/htdocs/resturant-pos/resources/js/lib/pricing/recurringSchedule.ts) (`evaluateRecurringPromotion`)
- **Shared Parity Vectors & Tests:** [recurring_schedule_vectors.json](file:///e:/xampp/htdocs/resturant-pos/tests/Fixtures/Pricing/recurring_schedule_vectors.json), [RecurringScheduleR055Test.php](file:///e:/xampp/htdocs/resturant-pos/tests/Feature/RecurringScheduleR055Test.php) (2 tests, 26 assertions passed).
- **Next Exact Roadmap Task:** `R056 — Coupons and Redemption Limits`


---

## R056 — Coupon Codes, Redemption Limits & Atomic Reservations (Completed)
- **Migration:** [2026_12_17_000017_create_coupon_schema_tables.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/database/migrations/2026_12_17_000017_create_coupon_schema_tables.php) (`restaurant_coupons`, `restaurant_coupon_customer_quotas`, `restaurant_coupon_reservations`, `restaurant_first_order_claims`).
- **Backend Services:**
  - [CouponCodeNormalizer.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/app/Services/CouponCodeNormalizer.php): Central normalisation (`trim`, uppercase, `A-Z0-9_-`, max 32 chars) and cryptographically secure code generation.
  - [CouponEligibilityEvaluator.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/app/Services/CouponEligibilityEvaluator.php): Non-mutating preview evaluation (never reserves or mutates counters; enforces `IDENTITY_UNVERIFIED` and `ORDER_HISTORY_UNAVAILABLE`).
  - [CouponReservationService.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/app/Services/CouponReservationService.php): Atomic `DB::transaction` with `lockForUpdate()`, idempotency key + request hash conflict detection, last-remaining quota protection, per-customer quota locking, first-order claim protection, `commit()`, `release()`, and `markReconciliationRequired()`.
- **Frontend Parity:** [coupon.ts](file:///e:/xampp/htdocs/resturant-pos/resources/js/lib/pricing/coupon.ts) (`normalizeCouponCode`, `checkCouponQuotaPreview`).
- **Tests:** [CouponR056Test.php](file:///e:/xampp/htdocs/resturant-pos/tests/Feature/CouponR056Test.php) (4 tests, 37 assertions passed).
- **Next Exact Roadmap Task:** `R057 — Buy X Get Y and Bundles`


---

## R057 — Buy X Get Y, Cheapest Eligible Item & Promotional Bundles (Completed)
- **Backend Services:**
  - [BuyXGetYRewardEvaluator.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/app/Services/BuyXGetYRewardEvaluator.php): Deterministic BXGY/BOGO/cheapest-eligible evaluator with separate/overlapping pools, no unit double-counting, paid-extra exclusion, `REWARD_SELECTION_REQUIRED` when reward item is missing, `max_applications` & `max_discount_pence` caps, and combo component exclusion.
  - [PromotionalBundleEvaluator.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/app/Services/PromotionalBundleEvaluator.php): Fixed-price & mix-and-match bundle evaluator with distinct group assignment and bundle price protection (never increases price).
- **Frontend Parity:** [bxgyBundle.ts](file:///e:/xampp/htdocs/resturant-pos/resources/js/lib/pricing/bxgyBundle.ts) (`evaluateBuyXGetY`).
- **Shared Parity Vectors & Tests:** [bxgy_bundle_vectors.json](file:///e:/xampp/htdocs/resturant-pos/tests/Fixtures/Pricing/bxgy_bundle_vectors.json), [BuyXGetYBundleR057Test.php](file:///e:/xampp/htdocs/resturant-pos/tests/Feature/BuyXGetYBundleR057Test.php) (1 test, 40 assertions passed).
- **Next Exact Roadmap Task:** `R058 — Channel and Customer Conditions`


---

## R058 — Branch, Terminal, Order Type, Channel, Customer Group & Delivery Conditions (Completed)
- **Backend Service:** [PromotionContextEvaluator.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/app/Services/PromotionContextEvaluator.php) (`Modules\Business\Services\PromotionContextEvaluator`)
  - Evaluates branch, terminal (with branch ownership check), independent sales channel & order type, verified customer identity, customer groups (`any`/`all` + exclusions), verified first-order, and delivery serviceability.
  - Unknown/unavailable offline identity, membership, order history, or delivery provider evidence is explicitly denied (`IDENTITY_UNVERIFIED`, `MEMBERSHIP_UNVERIFIED`, `ORDER_HISTORY_UNAVAILABLE`, `DELIVERY_ELIGIBILITY_UNAVAILABLE`).
- **Frontend Parity:** [promotionContext.ts](file:///e:/xampp/htdocs/resturant-pos/resources/js/lib/pricing/promotionContext.ts) (`evaluatePromotionContext`)
- **Shared Parity Vectors & Tests:** [promotion_context_vectors.json](file:///e:/xampp/htdocs/resturant-pos/tests/Fixtures/Pricing/promotion_context_vectors.json), [PromotionContextR058Test.php](file:///e:/xampp/htdocs/resturant-pos/tests/Feature/PromotionContextR058Test.php) (2 tests, 17 assertions passed).
- **Next Exact Roadmap Task:** `R059 — Stacking and Promotion Precedence`


---

## R058.1 — Promotion System Integration Audit & Workspace Correction (Completed)
- **Capability Matrix (R049–R058):**
  - `R049` Promotion Schema: **COMPLETE AND VERIFIED**
  - `R050` Product & Variant Discounts: **COMPLETE AND VERIFIED**
  - `R051` Category Discounts: **COMPLETE AND VERIFIED**
  - `R052` Order Discounts & Thresholds: **COMPLETE AND VERIFIED**
  - `R053` Discount Caps: **COMPLETE AND VERIFIED**
  - `R054` One-Time Scheduled Offers & UK DST: **COMPLETE AND VERIFIED**
  - `R055` Recurring Promotions & Holiday Exceptions: **COMPLETE AND VERIFIED**
  - `R056` Coupons, Quotas & Atomic Reservations: **COMPLETE AND VERIFIED** (backend + `/restaurant/pricing/coupons` UI; production checkout remains blocked by unimplemented order/customer authority)
  - `R057` Buy X Get Y & Promotional Bundles: **COMPLETE AND VERIFIED**
  - `R058` Branch, Terminal, Channel, Customer & Delivery Conditions: **COMPLETE AND VERIFIED**
- **UI Corrections:** Updated [Promotions.tsx](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/resources/js/pages/Pricing/Promotions.tsx) (`Promotions & Offers`) and [PromotionWorkspace.tsx](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/resources/js/components/PromotionWorkspace.tsx) (removed outdated `Draft Only (R051/R052/R057)` labels).
- **Next Exact Roadmap Task:** `R059 — Stacking and Promotion Precedence`


---

## R056.1 — Complete Six-Step Coupon Workspace & Dashboard Correction (Completed)
- **Six-Step Coupon Workspace:** [CouponWorkspace.tsx](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/resources/js/components/CouponWorkspace.tsx) (`1320px` 3-column layout: 6-step left nav, central scrollable editor, persistent right `Coupon Summary` panel, fixed header & footer, cryptographically secure code generation, linked promotion selector, explicit Unlimited vs 0/integer quota semantics, enforced verified identity, and Edit Draft prepopulation).
- **Coupons Dashboard & Controller:** [Coupons.tsx](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/resources/js/pages/Pricing/Coupons.tsx) (`Coupons & Redemptions` heading, `View`, `Edit Draft`, `Archive` actions), [CouponController.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/app/Http/Controllers/CouponController.php) (`update` endpoint `PATCH /restaurant/pricing/coupons/{coupon}`).
- **Build & Browser Verification:** `npm.cmd run build` passed (`✓ built in 4.38s`); `/restaurant/pricing/coupons` verified HTTP `200` with 0 console/network errors.
- **Next Exact Roadmap Task:** `R059 — Stacking and Promotion Precedence`


---

## R065 — Restaurant POS Workspace (Completed)
- **Backend & Route:** [PosController.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/app/Http/Controllers/PosController.php) (`GET /restaurant/pos`, `restaurant.pos.index` with `auth` middleware).
- **Frontend Workspace:** [Workspace.tsx](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/resources/js/pages/Pos/Workspace.tsx) — Three-panel touchscreen layout (left category rail, centre product catalogue, right current-selection panel with fixed summary & action footer), independent scrolling, responsive mobile cart drawer, keyboard shortcuts (`F2`, `F4`, `Esc`), cashier lock overlay, and `ONLINE` connectivity indicator.
- **Sidebar:** Added `Restaurant POS` (`/restaurant/pos`) in [app-sidebar.tsx](file:///e:/xampp/htdocs/resturant-pos/resources/js/components/app-sidebar.tsx).
- **Tests:** [PosWorkspaceR065Test.php](file:///e:/xampp/htdocs/resturant-pos/tests/Feature/PosWorkspaceR065Test.php) (2 tests passed).
- **Next Exact Roadmap Task:** `R066 — Search and Quick Actions`


### Option B Gate Distinction (Recorded 2026-12-20)
- **Phase 05 Development Readiness:** `PASS` (technical pricing/VAT/promotion parity & POS workspace verified in isolated dev environment).
- **Phase 05 Production Readiness:** `BLOCKED` (awaiting business owner approvals B01–B16, accountant approvals A01–A08, and post-approval verification E09).
- **R065 Development Acceptance:** `READY FOR REVIEW`


---

## R066 — Search & Quick Actions (Completed)
- **Migration:** [2026_12_20_000018_create_pos_favourites_table.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/database/migrations/2026_12_20_000018_create_pos_favourites_table.php) (`restaurant_pos_favourites`).
- **Backend:** [PosController.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/app/Http/Controllers/PosController.php) (`toggleFavourite`, `lookupBarcode` preserving leading zeros & rejecting sold-out/unknown/ambiguous barcodes).
- **Frontend:** [Workspace.tsx](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/resources/js/pages/Pos/Workspace.tsx) (`F2` unified product/SKU/variant search, `F3` barcode scan, `F4` favourites tab + star toggles, sold-out & allergen information modal).
- **Tests:** [PosSearchQuickActionsR066Test.php](file:///e:/xampp/htdocs/resturant-pos/tests/Feature/PosSearchQuickActionsR066Test.php) (2 tests passed).
- **Next Exact Roadmap Task:** `R067 — Cart and Modifiers`


---

## R067 — Cart & Modifiers (Completed)
- **Migration:** [2026_12_20_000019_create_pos_draft_carts_table.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/database/migrations/2026_12_20_000019_create_pos_draft_carts_table.php) (`restaurant_pos_draft_carts` with optimistic concurrency `version` and operator/business scope).
- **Backend:** [PosController.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/app/Http/Controllers/PosController.php) (`saveDraftCart`, `clearDraftCart`, and `draftCart` recovery in `index`), routes in [web.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/routes/web.php).
- **Tests:** [PosCartModifiersR067Test.php](file:///e:/xampp/htdocs/resturant-pos/tests/Feature/PosCartModifiersR067Test.php) (2 tests passed).
- **Next Exact Roadmap Task:** `R068 — Order Context`


---

## R068 — Order Context (Completed)
- **Migration:** [2026_12_20_000020_add_order_context_to_pos_draft_carts.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/database/migrations/2026_12_20_000020_add_order_context_to_pos_draft_carts.php) (`order_context_json` on `restaurant_pos_draft_carts`).
- **Backend:** [PosController.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/app/Http/Controllers/PosController.php) (`saveOrderContext` with `dine_in`, `takeaway`, `collection`, `telephone`, `delivery`, channel/fulfilment distinction, data minimisation, cart preservation, and optimistic concurrency `expected_version`), route `POST /restaurant/pos/cart/context` in [web.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/routes/web.php).
- **Tests:** [PosOrderContextR068Test.php](file:///e:/xampp/htdocs/resturant-pos/tests/Feature/PosOrderContextR068Test.php) (1 test, 18 assertions passed).
- **Next Exact Roadmap Task:** `R069 — Pricing Preview`


---

## R034.3 — Product Price Presentation & Variant Availability Correction (Completed)
- **Backend Service:** [ProductPricePresentationResolver.php](file:///e:/xampp/htdocs/resturant-pos/Modules/Business/app/Services/ProductPricePresentationResolver.php) (`Modules\Business\Services\ProductPricePresentationResolver`)
  - Resolves variant price ranges (`£4.79–£16.49`), single variant prices (`£4.79`), identical variant prices (`£4.99` without `£4.99–£4.99`), `Price not configured` for null/unpriced items, and `Free` for intentionally free items.
- **Frontend Parity:** [pricePresentation.ts](file:///e:/xampp/htdocs/resturant-pos/resources/js/lib/pricing/pricePresentation.ts) (`resolveProductPricePresentation`, `formatGbpPence`).
- **Tests:** [ProductPricePresentationR034_3Test.php](file:///e:/xampp/htdocs/resturant-pos/tests/Feature/ProductPricePresentationR034_3Test.php) (1 test, 8 assertions passed).
