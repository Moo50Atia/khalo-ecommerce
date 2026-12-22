# Staging Verification Checklist — Khalo E-commerce

- [ ] CI green on `sprint-phase1-corrections` (migrations, rollback, Pest, Larastan, Pint, audits).
- [ ] Private staging `.env` configured from `.env.staging.example` with `APP_DEBUG=false` and HTTPS enforced.
- [ ] Backup & restore drill completed against a scratch database.
- [ ] Synthetic product with multiple Color/Size variants created via admin UI.
- [ ] Guest → login → cart → payment-less checkout (`awaiting_approval`) verified in Arabic RTL.
- [ ] Customer cancel before approval and admin approve/reject/advance verified end-to-end.
