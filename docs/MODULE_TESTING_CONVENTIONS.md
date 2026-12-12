# Module Testing Conventions

**Task:** R008

- **Discovery:** `phpunit.xml` includes `Modules/*/tests/Unit` and `Modules/*/tests/Feature` in the `Unit` and `Feature` testsuites.
- **Commands:**
  - All tests: `php artisan test`
  - Single module: `php artisan test Modules/Restaurant/tests`
  - Specific class: `php artisan test Modules/Restaurant/tests/Feature/ExampleTest.php`
