# Authentication & Authorisation Architecture

**Task:** R004 | **Foundation:** Laravel Fortify (no second auth stack).

- **Central Auth:** Email/password, password reset, email verification, admin 2FA, secure HTTP-only session cookies, rate limiting.
- **Counter PIN Unlock:** Individual staff PINs stored as salted hashes (never plaintext); bound to registered `terminal_id`; retry limits + lockout + audit log.
- **Offline Authorisation:** Signed, time-bounded permission snapshot cached on branch edge / terminal; expires after configured offline window; privileged actions (e.g. refunds, excessive discounts) restricted or require supervisor PIN.
