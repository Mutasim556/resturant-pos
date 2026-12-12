# Restaurant Module Architecture

**Task:** R009 | **Namespace:** `Modules\Restaurant\` | **Version:** `1.0.0`

- **Registration:** `Modules\Restaurant\Providers\RestaurantServiceProvider` registered in `bootstrap/providers.php`.
- **Autoloading:** `"Modules\\Restaurant\\": "Modules/Restaurant/app/"` in `composer.json`.
- **Defaults (`config/restaurant.php`):** `GBP`, `en-GB`, `Europe/London` (schedule), `UTC` (storage). No hardcoded Spice n Grill data.
