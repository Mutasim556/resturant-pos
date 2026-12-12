# Environment Requirements — Restaurant POS / ERP

**Verified:** 2026-12-12 (R001)  
**Target OS:** Windows (`Microsoft Windows NT 10.0.26300.0`)

---

## 1. Verified Runtime & Tooling

| Component | Required / Recommended | Verified Version | Path |
| :--- | :--- | :--- | :--- |
| **PHP** | `^8.3` | `8.5.12` (NTS VC2022 x64) | `D:\laragon\bin\php\php-8.5.12-nts-Win32-vs17-x64\php.exe` |
| **Composer** | `2.x` | `2.11.1` | `C:\ProgramData\ComposerSetup\bin\composer.bat` |
| **Node.js** | `22.x` LTS | `v22.15.1` | `C:\Program Files\nodejs\node.exe` |
| **npm** | `10.x` | `10.9.2` (via `npm.cmd`) | `C:\Program Files\nodejs\npm.cmd` |
| **Git** | `2.x` | `2.49.0.windows.1` | `C:\Program Files\Git\cmd\git.exe` |
| **Laravel Installer** | `5.x` | `5.25.3` | `C:\Users\IT\AppData\Roaming\Composer\vendor\bin\laravel.bat` |
| **MySQL** | `8.4.x` | `mysql-8.4.3-winx64` (Laragon) | `D:\laragon\bin\mysql\mysql-8.4.3-winx64` |

---

## 2. Required PHP Extensions

All verified loaded via `php -m`:
`PDO`, `pdo_mysql`, `openssl`, `mbstring`, `xml`, `curl`, `fileinfo`, `zip`, `intl`, `gd`.

---

## 3. Recommended Application Stack (from `composer.json` & `package.json`)

- **Backend:** `laravel/framework: ^13.17`, `inertiajs/inertia-laravel: ^3.0`, `laravel/fortify: ^1.37.2`, `laravel/wayfinder: ^0.1.14`
- **Frontend:** `react: ^19.2.0`, `@inertiajs/react: ^3.0.0`, `typescript: ^5.7.2`, `tailwindcss: ^4.0.0`, `@tailwindcss/vite: ^4.1.11`, `vite-plus: 1.8.0`
- **QA / Tooling:** `pestphp/pest: ^5.4`, `larastan/larastan: ^3.9`, `laravel/pint: ^1.27`

---

## 4. Known Environment Notes

- **PowerShell `npm`:** `npm.ps1` is blocked by Windows PowerShell ExecutionPolicy; invoke `npm.cmd` in scripts/commands.
- **MySQL `PATH`:** `mysql` is not in the default `PATH`; reference `D:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe` or add it to `PATH` before R007.
- **Git:** `.git` is not initialized yet in `d:\laragon\www\resturant-pos`.
