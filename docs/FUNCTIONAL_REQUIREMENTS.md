# Functional Requirements Register

**Task:** R003 | **Priorities:** `Must Have`, `Should Have`, `Could Have`, `Future Scope`

| ID | Title | Module | Actor | Priority | Roadmap | Acceptance Criteria |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `FR-TENANT-001` | Multi-business & branch isolation | Business | Owner / System | Must Have | R012–R015 | Every query, job, cache, broadcast, export, and file is scoped to trusted `business_id` / `branch_id`; client IDs never trusted. |
| `FR-TENANT-002` | Counter & device registration | Business | Manager | Must Have | R016–R017, R022 | Unique terminal IDs bound to branch, printer/payment mappings, individual cashier PIN unlock. |
| `FR-MENU-001` | Configurable categories, products & variants | Restaurant | Manager | Must Have | R032–R034 | Data-driven hierarchy, sizes/weights/piece-counts, SKUs, barcodes, branch pricing & availability. |
| `FR-MENU-002` | Modifier & combo engine | Restaurant | Manager | Must Have | R035–R037 | Single/multi-select, min/max, conditional, paid extras, meal upgrades, combo substitutions; invalid combos blocked server-side. |
| `FR-MENU-003` | Allergen & recipe propagation | Restaurant | Manager | Must Have | R040–R045 | 14 UK allergens (`CONTAINS`, `CROSS_CONTACT_RISK`, `VERIFIED_ABSENCE`, `UNKNOWN`); unknown recipes blocked from online sale. |
| `FR-POS-001` | Counter POS checkout & shortcuts | Restaurant | Cashier | Must Have | R065–R071 | Touch/keyboard POS, search/barcode, favourites, order types (dine-in/takeaway/tel/collection/delivery), independent scroll, visible sync status. |
| `FR-POS-002` | Held-cart lifecycle | Restaurant | Cashier | Must Have | R068–R070 | Hold/resume/search/transfer/recover carts without creating revenue or kitchen work; concurrency lock + price/promo revalidation on resume. |
| `FR-PROMO-001` | Rule-based promotion engine | Restaurant | Manager | Must Have | R051–R064 | %, fixed pence, product/variant/category/order, Buy X Get Y, coupons, min spend, caps, `Europe/London` schedules, non-stackable default. |
| `FR-PROMO-002` | Manual discount & manager approval | Restaurant | Cashier / Supervisor | Must Have | R059–R060 | Cashier %/£ caps, mandatory reason, supervisor PIN escalation, offline approval restrictions, full audit. |
| `FR-ORDER-001` | Independent order & payment lifecycles | Restaurant | Cashier / Kitchen | Must Have | R072–R078 | Separate state machines for draft, held, confirmed order, payment, kitchen task, delivery, refund, sync. |
| `FR-KITCHEN-001` | Configurable KDS & station routing | Restaurant | Kitchen Staff | Must Have | R093–R098 | Configurable stations (grill, fryer, burger, bread, drinks, packing), parallel/dependent tasks, allergy alerts, printer fallback. |
| `FR-KITCHEN-002` | Dynamic customer waiting-time (ETA) | Restaurant | System / Manager | Must Have | R099–R106 | Workload, prep times, batch capacity, dependencies, overload/stale fallback; never overrides safe cooking. |
| `FR-CFD-001` | Customer-facing & collection displays | Restaurant | Customer / Cashier | Should Have | R104–R106 | Checkout display (items/total/ETA); public collection board (order IDs & status only; no PII/allergens). |
| `FR-PAYMENT-001` | Multi-tender payments & refunds | Payment | Cashier | Must Have | R079–R085 | Cash, card terminal, online, gift card, store credit, split tender, idempotent webhooks, full/partial refunds; no raw card/PIN/CVV. |
| `FR-CASH-001` | Cash drawer & shift reconciliation | Restaurant | Cashier / Supervisor | Must Have | R086–R092 | Shift open/float, cash in/out, safe drops, no-sale, expected vs actual cash, X/Z reports; card sales excluded from drawer cash. |
| `FR-OFFLINE-001` | Three-mode offline operation & sync | Core / Edge | System / Cashier | Must Have | R021–R031 | MODE A (Cloud+LAN), MODE B (LAN only), MODE C (IndexedDB fallback); transactional outbox/inbox, no silent LWW finance. |
| `FR-DINEIN-001` | Table management & bill splitting | Restaurant | Waiter | Should Have | R107–R113 | Floors/tables, open table orders (distinct from held carts), courses, transfer/merge, split by item/equal, tips/service charge. |
| `FR-ONLINE-001` | Public online ordering & delivery | OnlineOrdering | Customer | Should Have | R114–R124 | Branch menu, verified allergens, postcode zones, min order, delivery fees, branch acceptance, auto-pause when branch offline. |
| `FR-INVENTORY-001` | Ingredient inventory & purchasing | Restaurant | Inventory Mgr | Should Have | R125–R136 | Recipes, sub-recipes, reservation vs consumption, wastage vs unprepared cancel, POs, stock counts, COGS. |
| `FR-LOYALTY-001` | Customer profiles & loyalty | Restaurant | Cashier / Customer | Could Have | R137–R142 | Guest checkout, profiles, points/rewards, gift cards, GDPR export/deletion, separate allergy privacy. |
| `FR-REPORT-001` | Admin dashboard & financial reports | Restaurant | Owner / Accountant | Must Have | R143–R154 | Daily/weekly/monthly sales, VAT, cashbook, Z-reports, wastage, ETA accuracy, sync health; derived from posted data. |
| `FR-SAAS-001` | ~~Commercial SaaS & SuperAdmin~~ *(REMOVED FROM SCOPE — R008.1)* | — | — | REMOVED_FROM_SCOPE | R165–R173 | Removed per R008.1 scope correction. |
