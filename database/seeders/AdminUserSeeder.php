<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    private const UNSAFE_DEV_PASSWORD = 'Admin@123456';

    /**
     * Seed the default administrator account idempotently.
     */
    public function run(): void
    {
        $name = trim((string) config('admin.name', ''));
        $email = strtolower(trim((string) config('admin.email', '')));
        $configuredPassword = config('admin.password');

        if ($name === '') {
            throw new RuntimeException('Administrator name (ADMIN_NAME) must be configured.');
        }

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('A valid administrator email (ADMIN_EMAIL) must be configured.');
        }

        if (app()->isProduction()) {
            if (! is_string($configuredPassword) || trim($configuredPassword) === '') {
                throw new RuntimeException('ADMIN_PASSWORD must be explicitly configured in production.');
            }

            if ($configuredPassword === self::UNSAFE_DEV_PASSWORD) {
                throw new RuntimeException('Refusing to seed production administrator with the unsafe development password.');
            }

            $password = $configuredPassword;
        } else {
            $password = is_string($configuredPassword) && trim($configuredPassword) !== ''
                ? $configuredPassword
                : self::UNSAFE_DEV_PASSWORD;
        }

        DB::transaction(function () use ($name, $email, $password): void {
            $existing = User::query()->where('email', $email)->first();

            if ($existing !== null) {
                if (! (bool) $existing->is_admin) {
                    throw new RuntimeException("Conflict: an existing ordinary user already uses [{$email}]. Refusing to promote.");
                }

                return;
            }

            $admin = new User();
            $admin->forceFill([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
                'is_admin' => true,
                'status' => 'active',
            ]);
            $admin->save();
        });
    }
}
