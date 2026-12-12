# Database Migration Safety Policy

**Task:** R007

- **Incremental Only:** Use `php artisan migrate` for all dev/staging/prod updates.
- **Prohibited on Existing DBs:** Never run `migrate:fresh`, `migrate:reset`, `db:wipe`, `DROP DATABASE`, `DROP TABLE`, or `TRUNCATE TABLE` against development or production databases.
- **Pre-Migration Checklist:** Verify target DB, review migration SQL, back up existing data, obtain approval.
