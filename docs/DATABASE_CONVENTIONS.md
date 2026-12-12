# Database Conventions

**Task:** R004 | **Engine:** MySQL `8.4.3` (`utf8mb4_unicode_ci`, InnoDB)

- **Keys:** `CHAR(26)` ULID primary keys for distributed/offline-created entities; `BIGINT UNSIGNED` where local-only.
- **Money:** `BIGINT` or `INT` integer pence (GBP); **never** `FLOAT`/`DOUBLE`.
- **Quantities:** `DECIMAL(12,4)` for ingredient quantities & conversions.
- **Timestamps:** `TIMESTAMP` / `DATETIME` stored in **UTC**; business schedules interpreted in `Europe/London`; `business_date` (`DATE`) stored separately for post-midnight trading.
- **Immutability:** Posted financial records (`orders`, `payments`, `refunds`, `cash_movements`, `stock_movements`, `audit_logs`) are append-only; never soft-delete posted financial rows.
- **Concurrency:** `version` (`INT UNSIGNED`) for optimistic locking on `carts`, `promotions`, `menu_versions`.
