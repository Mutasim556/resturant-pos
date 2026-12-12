# Payment & Cash Register Architecture

**Task:** R004 | **Rule:** No raw PAN/PIN/CVV stored (`ADR-020`, `ADR-021`).

- **Provider Contracts:** `PaymentProviderContract` (`createIntent`, `capture`, `cancel`, `enquire`, `refund`, `verifyWebhook`).
- **Idempotency:** `idempotency_key` on all attempts; `payment_provider_events` deduplicates webhooks.
- **Cash Register:** `cash_sessions` + append-only `cash_movements` (float, cash sales, cash refunds, drops, in/out). Expected cash derived from movements; card payments excluded.
