# Database Configuration — Restaurant POS

**Task:** R007 | **Engine:** MySQL `8.4.3` (Community Server - GPL)

- **Development DB:** `restaurant_pos` (`127.0.0.1:3306`, `utf8mb4`, `utf8mb4_0900_ai_ci`, `InnoDB`, `REPEATABLE-READ`).
- **Isolated Test DB:** `restaurant_pos_test` (dedicated for MySQL integration/concurrency tests; `phpunit.xml` uses `sqlite :memory:` for fast unit/feature isolation).
- **Timezone Strategy:** DB & Laravel storage in `UTC`; restaurant schedules in `Europe/London`; display formatting in `en-GB`.
- **APP_KEY & Credentials:** Preserved existing `APP_KEY`; `.env` is excluded from Git; zero secrets committed.
