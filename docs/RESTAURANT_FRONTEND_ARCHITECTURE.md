# Restaurant Frontend Architecture

**Task:** R009

- **Layout:** `Modules/Restaurant/resources/js/layouts/RestaurantLayout.tsx` reuses shared `AppLayout`.
- **Dashboard:** `Modules/Restaurant/resources/js/pages/Dashboard/Index.tsx` (`Restaurant::Dashboard/Index`) renders initial setup state, UK defaults, and planned navigation groups with zero fictional metrics.
- **Types:** `RestaurantModuleConfig`, `RestaurantNavigationItem`, `RestaurantNavigationGroup`, `RestaurantDashboardProps` in `Modules/Restaurant/resources/js/types/index.ts`.
- **POS / KDS / CFD Boundary:** Future `/restaurant/pos`, `/restaurant/kitchen`, `/restaurant/customer-display`, `/restaurant/collection-display` will use dedicated fullscreen layouts separate from the admin sidebar.
