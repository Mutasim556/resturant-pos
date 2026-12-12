# Software Requirements Specification (SRS) — UK Restaurant POS, ERP & Online Ordering

**Task:** R003 | **Status:** READY FOR REVIEW | **Jurisdiction:** England-first (UK) | **Currency:** GBP (integer pence)

---

## 1. Product Vision & Scope

A production-grade, offline-first, multi-counter Restaurant POS, ERP, and Online Ordering SaaS platform built on **Laravel, Inertia.js, React, TypeScript, MySQL, and Tailwind CSS** as a **modular monolith** deployed to both **Central Cloud** and **Local Branch Edge** servers.

- **Target Businesses:** Small takeaways, dine-in restaurants, multi-branch operators, and future commercial SaaS subscribers.
- **Reference Menu:** `docs/references/spice-n-grill-menu-SOTON.pdf` (illustrative only; zero business-specific hardcoding).
- **In-Scope Modules:** Core, Business (Tenancy/Devices), Restaurant (Menu, Pricing, Promotions, POS, KDS, Inventory, Reports), OnlineOrdering, Payment (POS tender vs SaaS billing), Subscription, SuperAdmin.

---

## 2. Actors

| Actor | Role Summary |
| :--- | :--- |
| **Platform Super Admin** | SaaS platform governance, tenant onboarding, audited support access |
| **Restaurant Owner** | Business-wide settings, financials, branches, roles, menus |
| **Branch Manager** | Branch operations, staff, local pricing/availability, shift sign-off |
| **Supervisor** | Discount/void/refund approvals, cash drawer overrides |
| **Cashier** | Counter POS sales, held carts, cash/card checkout, shift open/close |
| **Waiter** | Dine-in tables, course sending, bill splitting |
| **Kitchen Manager / Staff** | KDS station queues, prep start/ready, delay alerts |
| **Inventory Manager** | Recipes, stock counts, POs, wastage |
| **Accountant** | VAT reports, cash reconciliation, financial exports |
| **Delivery Staff** | Assigned delivery fulfilment & completion |
| **Customer** | Online ordering, tracking, loyalty |

---

## 3. SRS Document Map

- [FUNCTIONAL_REQUIREMENTS.md](file:///d:/laragon/www/resturant-pos/docs/FUNCTIONAL_REQUIREMENTS.md)
- [NON_FUNCTIONAL_REQUIREMENTS.md](file:///d:/laragon/www/resturant-pos/docs/NON_FUNCTIONAL_REQUIREMENTS.md)
- [BUSINESS_RULES.md](file:///d:/laragon/www/resturant-pos/docs/BUSINESS_RULES.md)
- [USER_STORIES.md](file:///d:/laragon/www/resturant-pos/docs/USER_STORIES.md)
- [ROLE_PERMISSION_MATRIX.md](file:///d:/laragon/www/resturant-pos/docs/ROLE_PERMISSION_MATRIX.md)
- [ORDER_LIFECYCLE.md](file:///d:/laragon/www/resturant-pos/docs/ORDER_LIFECYCLE.md)
- [PAYMENT_LIFECYCLE.md](file:///d:/laragon/www/resturant-pos/docs/PAYMENT_LIFECYCLE.md)
- [PROMOTION_BUSINESS_RULES.md](file:///d:/laragon/www/resturant-pos/docs/PROMOTION_BUSINESS_RULES.md)
- [HELD_ORDER_REQUIREMENTS.md](file:///d:/laragon/www/resturant-pos/docs/HELD_ORDER_REQUIREMENTS.md)
- [KITCHEN_ETA_REQUIREMENTS.md](file:///d:/laragon/www/resturant-pos/docs/KITCHEN_ETA_REQUIREMENTS.md)
- [OFFLINE_REQUIREMENTS.md](file:///d:/laragon/www/resturant-pos/docs/OFFLINE_REQUIREMENTS.md)
- [INVENTORY_BUSINESS_RULES.md](file:///d:/laragon/www/resturant-pos/docs/INVENTORY_BUSINESS_RULES.md)
- [UI_SCREEN_INVENTORY.md](file:///d:/laragon/www/resturant-pos/docs/UI_SCREEN_INVENTORY.md)
- [HARDWARE_REQUIREMENTS.md](file:///d:/laragon/www/resturant-pos/docs/HARDWARE_REQUIREMENTS.md)
- [COMPLIANCE_REQUIREMENTS_DRAFT.md](file:///d:/laragon/www/resturant-pos/docs/COMPLIANCE_REQUIREMENTS_DRAFT.md)
- [ACCEPTANCE_TEST_SCENARIOS.md](file:///d:/laragon/www/resturant-pos/docs/ACCEPTANCE_TEST_SCENARIOS.md)
- [REQUIREMENTS_TRACEABILITY_MATRIX.csv](file:///d:/laragon/www/resturant-pos/docs/REQUIREMENTS_TRACEABILITY_MATRIX.csv)
- [OPEN_QUESTIONS.md](file:///d:/laragon/www/resturant-pos/docs/OPEN_QUESTIONS.md)
