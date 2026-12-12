# Inventory & Costing Architecture

**Task:** R004 | **Rule:** Immutable `stock_movements` ledger; derived `stock_balances` (`ADR-022`).

- **Recipes:** `recipe_versions` + `recipe_items` (`DECIMAL(12,4)`) for products, variants, modifiers, combos, and packaging.
- **Lifecycle:** `stock_reservations` on acceptance → `stock_movements` on consumption; unprepared cancel releases reservation; prepared cancel posts `wastages`.
- **Costing (`ADR-023`):** Weighted-average vs FIFO evaluated; weighted-average proposed for branch operational simplicity (pending approval).
