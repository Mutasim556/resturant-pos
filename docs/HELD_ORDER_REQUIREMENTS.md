# Held-Order (Held Cart) Requirements

**Task:** R003 | **Rule:** Separate state machine from confirmed dine-in open bills (`BR-HELD-001`).

- **Preserved Fields:** Unique reference, `branch_id`, `terminal_id`, `cashier_id`, customer ref (optional), variants, quantities, modifiers, special instructions, price snapshot, promo refs, timestamps (`created_at`, `held_at`, `updated_at`), expiration policy, version & sync status.
- **Supported Actions:** Hold, resume, search/filter (cashier, counter, date), transfer between authorised counters, rename/label, recover after restart, discard/restore, auto-expire.
- **Concurrency & Revalidation:** Optimistic/pessimistic lock prevents two counters checking out the same held cart simultaneously. On resume, revalidate prices, availability, allergens, and promotions; notify cashier of any changes.
