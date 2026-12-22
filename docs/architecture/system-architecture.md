# System Architecture — Khalo E-commerce (Phase 1 MVP)

## Architectural Style

Khalo E-commerce is a single-brand, modular Laravel monolith serving the Egyptian market (EGP currency, Arabic-first RTL experience). It is structured around clear domain boundaries so deferred capabilities (payments, shipping carriers, returns/refunds, WhatsApp/SMS notifications) can be added without rewriting core flows.

## Domain Modules

```text
Khalo Commerce
├── Identity
├── Authorization
├── Catalog
├── Inventory
├── Cart
├── Pricing
├── Promotions
├── Checkout
├── Orders
├── Notifications
├── Administration
└── Store Settings
```

## Layer Responsibilities

| Layer | Responsibility |
|---|---|
| Controllers | Thin HTTP entry points returning views or responses |
| Form Requests | Input validation and request-level authorization |
| Policies | Centralized domain access control (`Customer`, `Admin`, `Owner`) |
| Actions | Single-purpose atomic business operations (e.g., `SubmitOrderAction`, `CancelOrderAction`, `ApproveOrderAction`) |
| Services | Multi-step business workflows and pricing/inventory coordination |
| Repositories | Reusable database queries and persistence abstractions |
| Models | Eloquent relationships, casts, and domain helpers |
| Events & Listeners | Post-commit side effects (Arabic email notifications, audit logs) |
| Enums | Standardized domain statuses (e.g., `OrderStatus`, `UserRole`, `InventoryMovementReason`) |

## Extension Boundaries (Deferred from Phase 1)

- **Payments**: Order payment fields remain nullable; orders are never auto-marked paid; payment provider integration sits behind a dedicated service contract.
- **Shipping & Delivery**: Delivery statuses are manually updated by administrators; shipping fees and carrier webhooks remain configurable extension points.
- **Returns & Refunds**: Deferred until delivery operations are confirmed with Khalo.

## Marketplace Cleanup (Sprint 1 Target)

- Remove active vendor selection from product management and storefront filters.
- Retire vendor statistics, commission calculations, and subscription/plan workflows from active routes while preserving historical schema integrity via controlled migrations.
- Split `HandleOrdersControler` into dedicated Cart, Checkout, and Order controllers.
