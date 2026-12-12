# Database Security & Least-Privilege Policy

**Task:** R007

- **Separation of Privileges:** Separate credentials for local dev, automated testing (`restaurant_pos_test` only), production runtime (no `DROP`/`ALTER`), migrations, backups, and read-only reporting.
- **Network & Secrets:** Never expose MySQL to the public internet; never hardcode credentials in code or Git; never use `root` in production.
