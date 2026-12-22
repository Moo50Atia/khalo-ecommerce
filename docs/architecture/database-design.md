# Database Design — Khalo E-commerce (Phase 1 MVP)

## Core Principles

- **Monetary precision**: All EGP amounts are stored and calculated in **integer piastres** (`1 EGP = 100 piastres`) to prevent floating-point rounding drift.
- **Immutable order snapshots**: Submitted orders preserve product title, variant SKU/options, unit price in piastres, and the customer's full Egyptian address at purchase time so later catalog or address edits never mutate historical orders.
- **Transactional consistency**: Stock deduction, stock restoration, coupon redemption, and order status transitions run inside database transactions with row-level locks (`lockForUpdate()`).

## Entity Plan

| Entity | Phase 1 Responsibility |
|---|---|
| `users` | Roles (`customer`, `admin`, `owner`), suspension status, MFA settings for staff |
| `user_addresses` | Structured Egyptian addresses (governorate, city/district, street, building, floor, apartment, instructions, default flag) |
| `products` | Single-brand catalog; remove active vendor dependency; Arabic title/description, status (`draft`, `published`, `archived`), featured flag |
| `product_options` | Reusable option definitions (e.g., Color, Size) |
| `product_variants` | Unique SKU, option combination, price in piastres, stock quantity, availability, optional image; default variant for optionless products |
| `product_images` | Ordered gallery images with primary image flag |
| `inventory_movements` | Auditable ledger of all stock additions, adjustments, order deductions, and cancellation restorations with required reasons and references |
| `carts` & `cart_items` | Persistent authenticated customer carts separated from submitted `orders`; tracks selected variant, quantity, and captured price for price-change detection |
| `orders` | Reference code, customer snapshot, address snapshot, integer-piastre totals, nullable payment metadata, approval-based `status` |
| `order_items` | Immutable purchase snapshot per line item (product/variant reference, SKU, Arabic name, options, unit price, quantity) |
| `order_status_history` | Complete audit trail of every authorized status transition, actor, reason, and timestamp |
| `coupons` & `coupon_redemptions` | Fixed/percentage discounts, validity windows, global and per-customer caps, minimum order threshold, product scoping, transactional usage enforcement |
| `notifications` | Delivery tracking and retry state for failed post-commit notifications |
| `activity_logs` | Security-sensitive admin/owner actions (actor, timestamp, resource, outcome) |
| `store_settings` | Centralized single-brand configuration |

## Data Migration Strategy

- Migrate any legacy pending orders acting as shopping carts into `carts` and `cart_items`.
- Preserve existing submitted orders, references, and historical line items without destructive drops.
- Verify every migration supports clean `migrate` and `migrate:rollback` in SQLite and MySQL.
