# System Architecture — Restaurant POS, ERP & Online Ordering

**Task:** R004 | **Status:** READY FOR REVIEW | **Pattern:** Modular Monolith (Cloud + Branch Edge + Browser Fallback)

---

## 1. High-Level Architecture

One version-controlled **Laravel 13 + Inertia 3 + React 19 + TypeScript + MySQL 8.4.3 + Tailwind 4** codebase deployed to:
1. **Central Cloud:** Master config (businesses, branches, menus, prices, promotions, allergens), online ordering, cross-branch reporting, sync hub.
2. **Local Branch Edge:** Authoritative operational server for counter POS, held-cart leases, KDS, dynamic ETA, cash shifts, local printing, and offline outbox/inbox.
3. **Counter Browser Fallback (Dexie.js / IndexedDB + Workbox):** Emergency MODE C fallback for cached menu/promos/allergens, local held carts, and pending cash orders.

---

## 2. Technology Stack (R001 Verified)

- **Backend:** PHP `8.5.12`, Laravel `^13.17`, Inertia Laravel `^3.0`, Laravel Fortify `^1.37.2`, Wayfinder `^0.1.14`, MySQL `8.4.3`, Redis, Laravel Reverb.
- **Frontend:** React `^19.2.0`, TypeScript `^5.7.2` (strict), Tailwind CSS `^4.0.0`, shadcn/ui + Lucide React, Zustand (ephemeral UI state only), Dexie.js (IndexedDB), Workbox (PWA), Vite+ `1.8.0`.
- **Testing & QA:** Pest `^5.4`, Larastan `^3.9`, Pint `^1.27`, Vitest, Playwright, Docker.

---

## 3. Document Map

- [MODULE_ARCHITECTURE.md](file:///d:/laragon/www/resturant-pos/docs/MODULE_ARCHITECTURE.md) & [MODULE_DEPENDENCY_MATRIX.md](file:///d:/laragon/www/resturant-pos/docs/MODULE_DEPENDENCY_MATRIX.md)
- [DATABASE.md](file:///d:/laragon/www/resturant-pos/docs/DATABASE.md) & [DATABASE_CONVENTIONS.md](file:///d:/laragon/www/resturant-pos/docs/DATABASE_CONVENTIONS.md)
- [TENANCY_ARCHITECTURE.md](file:///d:/laragon/www/resturant-pos/docs/TENANCY_ARCHITECTURE.md) & [AUTHENTICATION_ARCHITECTURE.md](file:///d:/laragon/www/resturant-pos/docs/AUTHENTICATION_ARCHITECTURE.md)
- [OFFLINE_SYNC.md](file:///d:/laragon/www/resturant-pos/docs/OFFLINE_SYNC.md), [SYNC_EVENT_CONTRACTS.md](file:///d:/laragon/www/resturant-pos/docs/SYNC_EVENT_CONTRACTS.md), [SYNC_CONFLICT_POLICIES.md](file:///d:/laragon/www/resturant-pos/docs/SYNC_CONFLICT_POLICIES.md)
- [DATA_OWNERSHIP_MATRIX.csv](file:///d:/laragon/www/resturant-pos/docs/DATA_OWNERSHIP_MATRIX.csv)
- [API_CONTRACTS.md](file:///d:/laragon/www/resturant-pos/docs/API_CONTRACTS.md) & [FRONTEND_ARCHITECTURE.md](file:///d:/laragon/www/resturant-pos/docs/FRONTEND_ARCHITECTURE.md)
- [DECISIONS.md](file:///d:/laragon/www/resturant-pos/docs/DECISIONS.md) (`ADR-001`–`ADR-030`)
