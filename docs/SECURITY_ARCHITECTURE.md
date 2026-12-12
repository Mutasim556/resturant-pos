# Security Architecture

**Task:** R004

- **Transport & Sessions:** TLS/HTTPS (including local branch HTTPS for PWA/Service Worker), HTTP-only `Secure` `SameSite=Lax` cookies, CSRF protection, rate limiting.
- **Access Control:** Server-side Laravel Policies (`deny by default`), `TenantContext` middleware, hashed cashier PINs with lockout, device-specific API tokens with rotation.
- **Data Protection:** Encrypted backups, private file storage, zero secrets/PAN/CVV in logs, dependency vulnerability scanning.
