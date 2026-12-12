# Application Baseline — Restaurant POS

**Task:** R006 | **Status:** READY FOR REVIEW | **Date:** 2026-12-12

## 1. Roadmap Adjustment Note
`R006` verifies the existing `laravel/react-starter-kit` installation in `d:\laragon\www\resturant-pos` rather than reinstalling Laravel.

## 2. Installed Stack
- **Backend:** `Laravel Framework 13.45.0`, `PHP 8.5.12`, `inertiajs/inertia-laravel: ^3.0`, `laravel/fortify: ^1.37.2`, `laravel/wayfinder: ^0.1.14`, `pestphp/pest: ^5.4`.
- **Frontend:** `React ^19.2.0`, `@inertiajs/react: ^3.0.0`, `TypeScript ^5.7.2`, `Tailwind CSS ^4.0.0`, `vite-plus: 1.8.0`.
- **Environment:** `.env` present with `APP_KEY` set (not exposed). `.git` not yet initialized.

## 3. Baseline Checks
- `npm.cmd run types:check`: **PASS** (exit `0`)
- `npm.cmd run build`: **PASS** (exit `0`, `2332` modules, `8.21s`)
- `php artisan test`: **FAIL** (exit `2`, `8 passed, 34 failed` — `no such table: users` on `:memory:` SQLite; deferred to R007)
- `composer audit --no-interaction`: **FAIL** (exit `1`, `laravel/framework 13.45.0` advisories fixed in `>=13.46.0`)
- `npm.cmd audit --omit=dev`: **PASS** (exit `0`, `0` vulnerabilities)
