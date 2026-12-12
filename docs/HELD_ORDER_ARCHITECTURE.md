# Held-Order Architecture

**Task:** R004 | **Rule:** Separate `carts` (active/held) from `orders` (confirmed) and `table_sessions` (dine-in open bills) (`ADR-013`).

- **Concurrency:** `edit_lease_terminal_id`, `edit_lease_expires_at`, and `version` optimistic lock prevent two counters checking out the same held cart.
- **Resume Revalidation:** Re-runs `PriceResolver`, availability, allergen version check, and `PromotionEngine`, surfacing any diffs to the cashier.
