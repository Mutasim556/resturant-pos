# Restaurant POS / ERP — project documentation starter

**Status:** Planning only. No application code, test runs, browser verification or deployment are represented by this document.

This starter follows the supplied Grocery ERP combined documentation approach: architecture records, per-task implementation and verification reports, a progress register, issue tracking and independent audits. The original Grocery reports are examples of documentation practice, not evidence for this new system.

## 1. Project context and decisions awaiting approval

| Decision | Proposed choice | Status |
|---|---|---|
| ADR-001 | Separate restaurant repository; no modifications to Grocery ERP | Proposed |
| ADR-002 | Laravel + Inertia + React/TypeScript modular monolith | User stack / architecture proposed |
| ADR-003 | MySQL, matching reference workflow; same supported engine at edge/cloud | Proposed |
| ADR-004 | Local branch server + cloud, IndexedDB restricted emergency fallback | Proposed |
| ADR-005 | England-first; GBP and Europe/London | Proposed |
| ADR-006 | One task at a time; commercial SaaS after pilot | Proposed |
| ADR-007 | Offline card payment only via verified supported provider | Proposed |
| ADR-008 | Promotion schedule start inclusive/end exclusive; midnight next day | Proposed |

## 2. Documentation structure

Create documents incrementally, not hundreds of empty reports in R001. File names below are targets; do not mark planned documents as completed.

```text
AGENTS.md
docs/
  RESTAURANT_ROADMAP.txt
  RESTAURANT_PROJECT_DOCUMENTATION.md
  DEVELOPMENT_PROGRESS.md
  TASK_STATUS.json
  PHASE_STATUS.md
  SRS.md
  DECISIONS.md
  MODULE_ARCHITECTURE.md
  TENANCY_ARCHITECTURE.md
  DATABASE.md
  API_CONTRACTS.md
  UI_DESIGN_SYSTEM.md
  MENU_REFERENCE_AUDIT.md
  MENU_MODIFIER_ARCHITECTURE.md
  ALLERGEN_ARCHITECTURE.md
  PRICING_VAT_ARCHITECTURE.md
  PROMOTION_RULE_ENGINE.md
  POS_CART_AND_HOLD_ARCHITECTURE.md
  POS_PAYMENT_ARCHITECTURE.md
  CASH_RECONCILIATION.md
  OFFLINE_SYNC.md
  KITCHEN_WORKFLOW.md
  WAIT_TIME_ENGINE.md
  ONLINE_ORDERING_ARCHITECTURE.md
  INVENTORY_ARCHITECTURE.md
  UK_COMPLIANCE.md
  TEST_PLAN.md
  OUTSTANDING_ISSUES.md
  CHANGELOG.md
  RELEASE_CHECKLIST.md
  references/spice-n-grill-menu-SOTON.pdf
  tasks/R001_VERIFICATION_REPORT.md ...
  audits/AUDIT001_EXECUTIVE_PROGRESS_REPORT.md ...
  evidence/R001/ ...
```

## 3. Initial progress baseline

All 179 baseline task IDs are NOT STARTED; 0 approved, 0 implemented, 0 verified. The final six tasks are optional. Start only R001. Core phase gates are cumulative; optional expansions have separate acceptance.

| Phase | Tasks | Initial status |
|---|---|---|
| 01 — DISCOVERY, DESIGN AND FOUNDATION | R001–R010 | NOT STARTED |
| 02 — TENANCY, ADMIN AND DEVICES | R011–R020 | NOT STARTED |
| 03 — OFFLINE AND SYNCHRONISATION FOUNDATION | R021–R031 | NOT STARTED |
| 04 — MENU, MODIFIERS AND FOOD SAFETY DATA | R032–R045 | NOT STARTED |
| 05 — PRICING, VAT AND PROMOTIONS | R046–R064 | NOT STARTED |
| 06 — POS CART, HOLD AND ORDER LIFECYCLE | R065–R078 | NOT STARTED |
| 07 — PAYMENTS, CASH AND RECEIPTS | R079–R092 | NOT STARTED |
| 08 — KITCHEN DISPLAY AND WAITING TIME | R093–R106 | NOT STARTED |
| 09 — TABLES AND DINE-IN | R107–R113 | NOT STARTED |
| 10 — ONLINE ORDERING AND DELIVERY | R114–R124 | NOT STARTED |
| 11 — INGREDIENT INVENTORY AND PURCHASING | R125–R136 | NOT STARTED |
| 12 — CUSTOMERS, LOYALTY AND MARKETING | R137–R142 | NOT STARTED |
| 13 — REPORTING, FINANCE AND COMPLIANCE TOOLS | R143–R154 | NOT STARTED |
| 14 — PILOT, SECURITY AND PRODUCTION READINESS | R155–R164 | NOT STARTED |
| 15 — COMMERCIAL SAAS (AFTER PILOT) | R165–R173 | NOT STARTED |
| 16 — OPTIONAL MODERN EXPANSION (NOT PILOT PREREQUISITES) | R174–R179 | NOT STARTED |

## 4. Task plan template (before coding)

- Task ID / title / roadmap criterion:
- Existing code and Git state inspected:
- Prior approvals and prerequisites:
- In scope / explicitly out of scope:
- Proposed file changes and reuse:
- Schema / migration / data compatibility:
- UI states, keyboard, responsive and browser acceptance:
- Tenant/branch/device permissions:
- Offline and failure handling:
- Financial, privacy and food-safety implications:
- Automated and manual checks, including fixture data:
- Rollback or forward-fix strategy:
- Open questions / blocking risks:
- Plan approval (human/date): PENDING

## 5. Development progress entry template

```markdown
## Rxxx — Task title
Status: NOT STARTED / IN PROGRESS / BLOCKED / READY FOR REVIEW / APPROVED
Date:
Prerequisite evidence:
Plan approval:
Implementation summary:
Files changed:
Migration and rollback:
Commands and results (exact exit codes):
Test counts and failures:
Browser / hardware checks:
Security / offline / reconciliation checks:
Evidence paths:
Decisions / known gaps:
Review / commit:
Next task (do not execute):
```

## 6. Individual verification report template

Use one report per task or correction. Record checks that were not run explicitly. Do not fabricate metrics, screenshots or commit hashes.

| Acceptance criterion | Evidence / command | PASS / FAIL / NOT RUN | Notes |
|---|---|---|---|
| Roadmap-specific criterion | Pending | NOT RUN | |
| Backend validation / tenant isolation | Pending | NOT RUN | If applicable |
| Relevant automated tests / real DB concurrency | Pending | NOT RUN | If applicable |
| Frontend typecheck / lint / build | Pending | NOT RUN | If applicable |
| Authenticated browser workflow / responsive UI | Pending | NOT RUN | If applicable |
| Offline failure/replay / financial reconciliation | Pending | NOT RUN | If applicable |
| Compliance / hardware approval | Pending | NOT RUN | If applicable |

Conclude with actual status, unresolved issues, corrective task IDs, human approval and next task. A criterion can be N/A only with reason. A failed blocking check cannot be treated as completed.

## 7. Executive audit template

- Audit date, repository path, branch, exact commit and uncommitted changes.
- Baseline task count and distinct corrective IDs; approved/verified/implemented-unverified/partial/failed/blocked/not-started classifications. Count only baseline IDs in baseline completion percentage. Optional scope reported separately.
- Last consecutively approved task and last fully approved phase; reconcile conflicts with progress logs.
- Actual technical checks: commands, environment, test DB isolation, exits, assertions, build/type/lint, browser and hardware scope.
- Findings with severity, affected task, reproduction/evidence and correction plan.
- Next recommended task and release blockers; never mark future or untested tasks complete.

## 8. Architecture decision template

ADR-ID / date / state (proposed, approved, superseded) / context / alternatives / chosen design / consequences / security & offline impacts / migration and compatibility / test evidence / human approval.

## 9. Compliance register template

For every requirement record source URL, checked date, jurisdiction, applicability (yes/no/unknown), legal vs guidance vs recommended design, affected task, product behaviour, restaurant operational responsibility, required evidence, reviewer, review date, status. Unknown blocking items prevent relevant live sales. See roadmap section 8 for the initial source register. Verify regulatory changes before rollout.

## 10. Issue register template

Issue ID, related task, severity, description, reproducible steps, expected/actual, data/security/financial impact, evidence, corrective task, owner, status and regression test. Keep original IDs stable; use suffixes for corrections.

## 11. UI acceptance principles

Admin: shared page header, accessible responsive sidebar, contextual branch selector, semantic metric cards from real data, paginated tables, preserved filters and dialog fixed footers. POS: independent catalog/cart scrolling, always-visible checkout footer, quick product search, hold/resume, discount preview and clear connection state. KDS: station boards, delays, allergy warnings, status text and timers. Customer display: order references only, live/stale distinction. Online: mobile-first, accessible checkout, full prices and verified allergen information. Test create/edit/save/refresh, invalid entries, keyboard, focus, light/dark/system and common breakpoints.

## 12. First-task state

R001 is NOT STARTED. Copy the roadmap, this document, AGENTS.md and the menu PDF into the target workspace before using the roadmap's first-task prompt. This document is a starter, not a combined history of completed work.
