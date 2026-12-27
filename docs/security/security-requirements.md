# Security Requirements — Khalo E-commerce

Aligned with [OWASP ASVS](https://asvs.owasp.org/) and the [OWASP Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html).

## Threat Controls

| Risk | Required Control |
|---|---|
| Broken access control | Strict ownership checks, Laravel Policies, and role middleware (TC-10, TC-11, TC-21) |
| Unauthorized cancellation | Server-side status + ownership validation inside locked transactions (TC-07) |
| Privilege escalation | No public admin registration; owner-only staff provisioning; mandatory admin MFA |
| Price manipulation | Server-authoritative integer-piastre calculation (TC-04) |
| Coupon abuse | Transactional redemption limits and expiration enforcement (TC-15) |
| Duplicate checkout | Idempotent order submission inside database transactions (TC-05) |
| Inventory inconsistency | Atomic row-locked stock updates and movement ledger (TC-13, TC-14) |
| SQL injection | Eloquent / parameterized queries only |
| XSS & CSRF | Blade auto-escaping, sanitized content, Laravel CSRF tokens |
| Malicious uploads | Strict MIME/size validation and safe storage paths |
| Session abuse | Secure cookies, immediate session invalidation upon account suspension (TC-19) |
| Audit & logging | Log actor, timestamp, resource, and outcome for sensitive actions without leaking secrets |
