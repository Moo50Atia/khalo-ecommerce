# Testing Strategy — Khalo E-commerce (Phase 1 MVP)

## Tooling

| Tool | Purpose |
|---|---|
| Pest | Unit and feature regression tests |
| Laravel Database Testing | Relationship, migration, rollback, and transaction integrity |
| HttpRunner | HTTP workflow verification |
| Laravel Dusk | Browser regression testing |
| Playwright | End-to-end customer and admin RTL journeys |
| Larastan | Static analysis (`phpstan.neon`) |
| Laravel Pint | Code style enforcement |
| Composer Audit & npm Audit | Dependency vulnerability checks |
| GitHub Actions | Automated CI verification on push and PR |

*Performance, load, and stress testing are explicitly excluded from Phase 1.*

## Sprint Quality Gates

Every sprint must verify:
1. All existing regression tests and new feature tests pass.
2. Security and authorization checks pass.
3. Database migrations and rollbacks succeed cleanly.
4. Static analysis (Larastan) and formatting (Pint) pass.
5. Dependency audits pass.
6. Documentation is updated alongside code changes.
7. Independent verification is completed before merging.
