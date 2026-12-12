# Payment Security & PCI DSS Requirements

**Task:** R005 | **Source:** `https://www.pcisecuritystandards.org/`

- **Scope Minimisation:** Use provider-hosted payment pages, SDKs, or certified card terminals with tokenisation. **Never** store raw PAN, CVV/CVC, or card PINs.
- **Controls:** SCA where applicable, HMAC-verified webhooks, idempotency keys, offline card restrictions per provider policy. Do not claim PCI DSS certification.
