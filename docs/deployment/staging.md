# Private Staging Deployment — Khalo E-commerce

## Staging Environment Requirements

- **Transport**: HTTPS enforced with valid TLS certificate.
- **Access Control**: Private staging protected from public indexing (`robots.txt` disallow + HTTP auth / IP or VPN restriction).
- **Isolation**: Dedicated `.env` configuration and separate staging database (never shared with local or production).
- **Debugging**: `APP_DEBUG=false`, structured error logging with sensitive field redaction.
- **Test Data**: Synthetic Egyptian customer accounts and sample products with variants (no real PII).
- **Mail Sandbox**: Test SMTP sink (e.g., Mailpit / Mailtrap) to verify Arabic transactional emails without emailing external recipients.
- **Owner Provisioning**: Secure Owner account with MFA enabled.
- **Resilience**: Documented and tested database backup + restore drill and deployment rollback procedure.
