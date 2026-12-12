# Inertia Module Page Resolution

**Task:** R008

- **Convention:** `Module::Page/Index` → `Modules/{Module}/resources/js/pages/{Page}/Index.tsx` (e.g. `Restaurant::POS/Index`, `Restaurant::Products/Index`).
- **Tailwind CSS v4:** `@source '../../Modules/*/resources/js/**/*.tsx';` configured in `resources/css/app.css`.
- **Case Sensitivity:** Exact PascalCase/kebab-case matching required for Linux production compatibility.
