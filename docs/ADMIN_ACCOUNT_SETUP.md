# Administrator Account Setup (R012.1)

## Overview
The default administrator account is provisioned idempotently via `Database\Seeders\AdminUserSeeder` using configuration in `config/admin.php`.

## Environment Configuration
Local development defaults are documented in `.env.example`:
```env
ADMIN_NAME="Restaurant Admin"
ADMIN_EMAIL=admin@restaurant.test
ADMIN_PASSWORD=Admin@123456
```

- **Local/Testing:** If `ADMIN_PASSWORD` is omitted, `AdminUserSeeder` falls back to `Admin@123456`.
- **Production:** `ADMIN_NAME`, `ADMIN_EMAIL`, and `ADMIN_PASSWORD` must be explicitly configured. `AdminUserSeeder` refuses to run in `production` if `ADMIN_PASSWORD` is empty or matches the unsafe development default (`Admin@123456`).

## Execution Commands
Run the dedicated seeder:
```bash
php artisan db:seed --class=AdminUserSeeder
```

Run the standard development seeder (automatically invokes `AdminUserSeeder` in `local` and `testing` environments):
```bash
php artisan db:seed
```

## Authorisation & Safety Guarantees
- **Schema:** `users.is_admin` (`boolean`, default `false`) and `users.status` (`string`, default `'active'`) added via `2026_12_13_000001_add_admin_and_status_columns_to_users_table`. Neither column is mass-assignable on `App\Models\User`.
- **Policies:** `Modules\Business\Policies\BusinessPolicy` and `Modules\Business\Policies\BranchPolicy` authorise users where `is_admin === true` and `status === 'active'`.
- **Idempotency:** Re-running `AdminUserSeeder` does not create duplicate accounts, does not reset existing administrator passwords, and does not overwrite existing profile data.
- **Conflict Protection:** If an existing ordinary user (`is_admin === false`) already uses the configured `ADMIN_EMAIL`, `AdminUserSeeder` throws a `RuntimeException` and refuses to silently promote the account.
- **Business & Branch Records:** Existing businesses and branches are preserved untouched.
