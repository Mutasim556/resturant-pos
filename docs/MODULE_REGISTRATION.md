# Module Registration & Discovery

**Task:** R008 | **Approach:** Explicit Laravel Service-Provider Modular Monolith (`ADR-001`)

- **Autoloading:** `"Modules\\": "Modules/"` in `composer.json` (`autoload.psr-4`).
- **Registration:** Each enabled module registers its `ModuleServiceProvider` in `bootstrap/providers.php`.
- **Lifecycle:** `Planned` → `Installed` → `Enabled` → `Disabled` → `Deprecated`. Disabling a module never deletes financial records or tables.
