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
