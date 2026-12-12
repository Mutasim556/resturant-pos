# Module Dependency Matrix

**Task:** R004 | **Rule:** Acyclic dependencies; shared modules never depend on `Restaurant` internals.

| Module | Allowed Dependencies | Prohibited Dependencies |
| :--- | :--- | :--- |
| `Core` | None (framework/PHP only) | `Business`, `Sync`, `Payment`, `Restaurant` |
| `Business` | `Core` | `Restaurant`, `Sync`, `Payment` |
| `Sync` | `Core`, `Business` | `Restaurant` internals (uses `Core` event contracts) |
| `Payment` | `Core`, `Business` | `Restaurant` internals |
| `Restaurant` | `Core`, `Business`, `Sync`, `Payment` | — |
