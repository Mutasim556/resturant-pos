# Audit Architecture

**Task:** R004 | **Table:** `audit_logs` (append-only, immutable)

- **Audited Events:** Auth/PIN lockouts, permission changes, device registration/revocation, price/menu/promo/allergen publication, manual discounts, manager approvals, held-cart transfers, order confirm/cancel, payments/refunds, cash drawer movements, stock adjustments, sync conflicts, financial exports.
- **Fields:** `id` (ULID), `business_id`, `branch_id`, `terminal_id`, `actor_id`, `action`, `subject_type`, `subject_id`, `reason`, `metadata` (redacted; no passwords/PAN/unnecessary health data), `occurred_at` (UTC).
