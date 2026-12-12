# Acceptance Test Scenarios (Given / When / Then)

**Task:** R003 | **Scope:** Minimum 32 automated/browser acceptance scenarios for future implementation.

- **AT-001:** Given Tenant A & B, When Tenant A requests Tenant B's order/product, Then HTTP 403/404 and zero data returned.
- **AT-002:** Given 3 counters, When all 3 submit orders simultaneously on MySQL, Then all 3 succeed with unique sequential references and no deadlocks.
- **AT-003:** Given a product-specific % discount, When added to cart, Then only that product is discounted.
- **AT-004:** Given a category-specific fixed discount, When eligible items are in cart, Then fixed pence discount applies without going negative.
- **AT-005:** Given a £30 min-spend promo, When basket is £29.99 vs £30.00, Then promo applies only at >= £30.00.
- **AT-006:** Given 20% off capped at £10, When basket is £80, Then discount is £10.00 (1000p), not £16.00.
- **AT-007:** Given promo 10:00–00:00 `Europe/London`, When checked at 09:59, 10:00, 23:59, 00:00, Then active only at 10:00–23:59:59.
- **AT-008:** Given a held cart with an active promo, When promo expires before resume, Then resume revalidates and notifies cashier.
- **AT-009:** Given 2 overlapping promos with stacking disabled, When both qualify, Then highest-priority promo applies.
- **AT-010:** Given a cashier with 10% cap, When attempting 25% discount without supervisor PIN, Then blocked with 403.
- **AT-011:** Given a held cart on Counter 1, When Counter 2 resumes it, Then cart loads with revalidated prices/stock.
- **AT-012:** Given 2 cashiers resuming the same held cart simultaneously, When both click checkout, Then only one succeeds; second gets conflict notice.
- **AT-013:** Given an unsynchronised held cart in IndexedDB, When browser restarts, Then held cart is recovered.
- **AT-014:** Given internet failure (MODE B/C), When cash checkout completes, Then order & cash movement persist locally and queue in outbox.
- **AT-015:** Given network drop during card payment, When reconnected, Then system queries idempotency key before retry/void.
- **AT-016:** Given duplicate order sync event, When replayed, Then inbox deduplicates and applies once.
- **AT-017:** Given duplicate payment webhook, When received twice, Then second is idempotently ignored.
- **AT-018:** Given rising kitchen workload, When new order is priced, Then ETA increases dynamically.
- **AT-019:** Given an order with Grill + Fryer items, When accepted, Then both stations receive tasks simultaneously.
- **AT-020:** Given a kitchen station marked unavailable, When routing or ETA runs, Then fallback/overload warning is shown.
- **AT-021:** Given an order delayed past promised time, When manager/KDS delays it, Then customer tracking updates.
- **AT-022:** Given a product marked sold-out during checkout, When cashier submits, Then checkout blocks and notifies cashier.
- **AT-023:** Given a recipe/allergen update, When published, Then new version activates atomically and alerts staff.
- **AT-024:** Given a discounted order, When partially refunded, Then refund amount respects proportional/line net paid.
- **AT-025:** Given cash sales + cash refunds, When shift closes, Then expected drawer cash equals float + cash sales - cash refunds.
- **AT-026:** Given a combo meal (e.g. Variety Meal), When accepted, Then component ingredients deduct accurately.
- **AT-027:** Given prepared food cancelled, When voided, Then wastage is recorded and stock is not falsely restored.
- **AT-028:** Given unprepared order cancelled, When voided, Then stock reservation is released without consumption.
- **AT-029:** Given branch loses WAN, When online customer attempts immediate order, Then online ordering pauses/rejects safely.
- **AT-030:** Given BST clock transition, When promo schedule evaluates, Then `Europe/London` boundary remains accurate.
- **AT-031:** Given a historical order, When menu prices increase, Then historical receipt remains unchanged.
- **AT-032:** Given an expired SaaS subscription, When owner logs in, Then historical financial records remain intact and exportable.
