# Backup & Disaster Recovery

**Task:** R004 | **Targets (Proposed):** Cloud RPO <= 15m, RTO <= 1h; Branch Edge RPO <= 15m, RTO <= 1h.

- **Scope:** Cloud MySQL, Branch Edge MySQL, `.env`/config, private files, `document_snapshots`, `sync_checkpoints`.
- **Controls:** Encrypted automated daily backups + binlog/WAL archiving, off-site replication, periodic restore drills.
- **Duplicate Prevention:** Never restore a stale branch DB without reconciling `sync_checkpoints` and `sync_outbox` against Cloud.
