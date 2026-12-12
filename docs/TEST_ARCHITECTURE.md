# Testing Architecture

**Task:** R004

- **Layers:** Pest unit/feature tests, real MySQL `8.4.3` concurrency tests, PHP/TypeScript pricing parity tests (shared JSON fixtures), Vitest unit tests, Playwright E2E + offline/accessibility tests.
- **Isolation:** Dedicated disposable test DBs only; never run destructive tests against dev/prod data.
- **Standard Fixture:** 2 businesses, multiple branches, 3 counters, multiple kitchen stations, promotions, payments, refunds, and inventory movements.
