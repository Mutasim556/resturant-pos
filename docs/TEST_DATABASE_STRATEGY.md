# Test Database Strategy

**Task:** R007

- **Fast Unit/Feature Tests:** `phpunit.xml` (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`).
- **MySQL Concurrency & Integrity Tests:** Dedicated `restaurant_pos_test` database (`MySQL 8.4.3`). Never run automated tests against `restaurant_pos`, production, or Grocery ERP databases.
- **Safety Guard:** Test harnesses must verify `APP_ENV=testing` and `DB_DATABASE` ends with `_test` or is `:memory:` before executing destructive test setup.
