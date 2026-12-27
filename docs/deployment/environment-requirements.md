# Environment Requirements (Private Staging)

- PHP `^8.2` (8.3 recommended), Composer 2, Node.js 20, MySQL 8.0.
- HTTPS enforced, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`.
- Valid `APP_KEY` required for encrypted `mfa_secret` and `mfa_recovery_codes` columns.
- No production payment keys or shipping carrier credentials are required in Phase 1.
