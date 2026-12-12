# Threat Model

**Task:** R004

| Threat | Mitigation |
| :--- | :--- |
| Cross-tenant data leakage / BOLA | `TenantContext` + Eloquent scopes + Policy checks + two-tenant negative tests |
| Cashier PIN abuse / stolen terminal | Salted PIN hashes, retry lockout, device token revocation, short offline grant TTL |
| Unauthorised discounts / refunds | Server-side cap enforcement, supervisor PIN escalation, append-only `audit_logs` |
| Payment webhook forgery / replay | HMAC signature verification + `payment_provider_events` idempotency |
| Sync event replay / tampering | Signed device tokens, `sync_inbox` deduplication, schema validation |
| Malicious browser cache tampering | Server re-validates all prices/promos/permissions on sync & online checkout |
