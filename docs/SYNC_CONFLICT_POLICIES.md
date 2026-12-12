# Sync Conflict Policies

**Task:** R004 | **Rule:** Never use silent last-write-wins on confirmed financial transactions.

| Entity | Conflict Scenario | Policy |
| :--- | :--- | :--- |
| **Confirmed Orders / Payments / Refunds** | Duplicate `idempotency_key` or `event_id` | Deduplicate via `sync_inbox`; never overwrite posted records. |
| **Held Carts** | Concurrent edit from two counters | Edit lease + `version` check; conflicting MODE C edit routed to `sync_conflicts` for manual review. |
| **Menu / Prices / Promos / Allergens** | Stale branch/terminal version | Cloud atomic `menu_version_id` wins; historical orders keep original snapshot. |
| **Promo Quotas** | Exhausted quota during MODE C | Route to `sync_conflicts` for manager review; never silently increase customer's historical payable amount. |
