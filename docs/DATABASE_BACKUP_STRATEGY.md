# Database Backup & Recovery Strategy

**Task:** R007

- **Scope:** Development (`restaurant_pos`), Cloud Production, and Local Branch Edge MySQL databases.
- **Controls:** Store backups outside `public/` and Git-tracked paths; encrypt production backups; never expose credentials in backup scripts or docs; never copy production PII into development.
- **Verification:** Periodic restore drills + checkpoint reconciliation before restoring branch edge DBs.
