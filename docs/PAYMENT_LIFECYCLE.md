# Payment & Refund Lifecycle

**Task:** R003 | **Rule:** Idempotency keys required; no raw PAN/PIN/CVV stored (`NFR-SEC-002`).

## 1. Supported Tenders
Cash, Card Terminal, Contactless, Online Payment, Gift Card, Store Credit, Split Tender, Partial Payment, Deposits.

## 2. Payment States
`Pending` → `Authorised` → `Captured` → `PartiallyRefunded` → `Refunded` (or `Pending` → `Failed` / `Cancelled`).

## 3. Key Rules
- **Interrupted Payment Recovery:** On network drop during checkout, query provider by idempotency key before retrying or voiding; never double-charge.
- **Offline Card Payments:** Not assumed available; depends on provider & merchant settings. Never mark deferred transactions `Captured` before verified outcome.
- **Drawer Cash:** Only `Cash` tender increases physical drawer cash; `Card` and `Online` never affect drawer cash.
