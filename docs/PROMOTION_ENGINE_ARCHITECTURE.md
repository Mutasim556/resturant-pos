# Promotion Engine Architecture

**Task:** R004 | **Rule:** Versioned declarative JSON/relational rules — **no** arbitrary executable code (`ADR-011`).

- **Versioning:** `promotions` → immutable `promotion_versions` (`conditions`, `targets`, `rewards`, `schedules` in `Europe/London`).
- **Offline Quotas (`ADR-012`):** Globally capped promotions allocate bounded `promotion_quotas` to branches/devices; MODE C cannot exceed allocated quota.
- **Immutability:** `promotion_redemptions` reference `promotion_version_id`; historical discounts are never altered on sync.
