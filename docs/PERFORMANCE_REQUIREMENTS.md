# Performance & Scalability Requirements

**Task:** R004 | **Note:** Proposed targets — not measured benchmarks.

- **POS UI:** Product search `< 50ms` local, cart recalculation `< 100ms`, local checkout `< 500ms` (LAN).
- **Kitchen & Sync:** KDS ticket delivery `< 1s` (LAN), ETA recalculation `< 200ms`, bounded sync batches (100–500 events/batch).
- **Concurrency:** >= 3–5 simultaneous counters per branch on MySQL `8.4.3` without lock contention.
- **DB Patterns:** Composite indexes on `(business_id, branch_id, created_at)`, `(business_id, order_number)`, cursor pagination, eager loading.
