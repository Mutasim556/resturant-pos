# Architecture Decision Records (ADR Index)

**Task:** R004 | **Status:** All ADRs are `PROPOSED` (awaiting human sign-off).

| ID | Title | Status | Roadmap |
| :--- | :--- | :---: | :--- |
| `ADR-001` | Explicit Laravel service-provider modular monolith (over Nwidart) | PROPOSED | R008 |
| `ADR-002` | Laravel 13 + Inertia 3 + React 19 + TypeScript + Tailwind 4 stack | PROPOSED | R006 |
| `ADR-003` | MySQL 8.4.3 primary relational database (Cloud & Branch Edge) | PROPOSED | R007 |
| `ADR-004` | Shared-database multi-tenancy with strict `business_id`/`branch_id` scoping | PROPOSED | R015 |
| `ADR-005` | Single codebase deployed to Cloud and Local Branch Edge | PROPOSED | R021 |
| `ADR-006` | Branch Edge transactional authority for accepted orders & cash | PROPOSED | R021–R023 |
| `ADR-007` | ULID (`CHAR(26)`) primary keys for distributed entities | PROPOSED | R024 |
| `ADR-008` | Integer-pence (`BIGINT`/`INT`) GBP monetary storage | PROPOSED | R046 |
| `ADR-009` | UTC stored timestamps; `Europe/London` business schedules | PROPOSED | R018, R055 |
| `ADR-010` | PHP & TypeScript pricing parity via shared JSON fixtures | PROPOSED | R046–R050 |
| `ADR-011` | Versioned declarative promotion rule engine (no arbitrary code) | PROPOSED | R051–R064 |
| `ADR-012` | Preallocated branch/device quotas for offline-capped promotions | PROPOSED | R058 |
| `ADR-013` | Held-cart edit leases & optimistic concurrency (`version`) | PROPOSED | R068–R070 |
| `ADR-014` | Independent order, kitchen task, and payment state machines | PROPOSED | R072–R085 |
| `ADR-015` | Transactional outbox & inbox deduplication for offline sync | PROPOSED | R024–R026 |
| `ADR-016` | Entity-specific sync conflict policies (no silent LWW finance) | PROPOSED | R023, R030 |
| `ADR-017` | Dexie.js (IndexedDB) + Workbox emergency fallback (MODE C) | PROPOSED | R028–R029 |
| `ADR-018` | Station-based kitchen task orchestration (parallel & sequential) | PROPOSED | R093–R098 |
| `ADR-019` | Dynamic station-capacity waiting-time (ETA) estimator | PROPOSED | R099–R106 |
| `ADR-020` | Payment provider abstraction with idempotency & webhooks | PROPOSED | R079–R085 |
| `ADR-021` | Immutable posted financial & cash movement records | PROPOSED | R086–R092 |
| `ADR-022` | Append-only ingredient stock ledger & derived balances | PROPOSED | R125–R136 |
| `ADR-023` | Weighted-average inventory costing policy (pending finance sign-off) | PROPOSED | R135 |
| `ADR-024` | Laravel Reverb & Echo private tenant-scoped WebSockets + polling fallback | PROPOSED | R093–R098 |
| `ADR-025` | Local print agent & ESC/POS hardware abstraction | PROPOSED | R084, R096 |
| `ADR-026` | Immutable historical menu, price, and allergen snapshots | PROPOSED | R043–R044 |
| `ADR-027` | Laravel Fortify auth + hashed counter PIN + bounded offline grants | PROPOSED | R011, R017 |
| `ADR-028` | Encrypted backups & checkpoint-aware disaster recovery | PROPOSED | R155–R164 |
| `ADR-029` | Cloud/Edge rolling-update & sync schema version compatibility | PROPOSED | R023 |
| `ADR-030` | ~~SaaS subscription & entitlement boundaries~~ *(WITHDRAWN — R008.1)* | WITHDRAWN | R165–R173 (Removed) |
