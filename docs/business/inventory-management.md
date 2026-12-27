# Inventory Management — Khalo E-commerce

## Phase 1 Scope

Single inventory location tracked at the **product variant** level.

## Core Rules

| Action | Inventory Behavior |
|---|---|
| Add product to cart | No deduction |
| Update cart quantity | Validate availability only |
| Submit order | Deduct stock atomically inside DB transaction |
| Admin approves order | No additional deduction |
| Customer cancels before approval | Restore stock exactly once |
| Admin rejects order | Restore stock exactly once |
| Admin cancels during preparation / ready for delivery | Restore stock exactly once |
| Repeat cancellation request | No additional restoration (idempotent guard) |
| Order shipped / delivered | No additional deduction |

## Auditability & Concurrency

- Every manual stock addition or adjustment requires a mandatory reason and writes an `inventory_movements` record linked to the acting administrator.
- Concurrent checkout for the last remaining unit (TC-13) uses row-level locking (`SELECT ... FOR UPDATE`) on the variant row so at most one order succeeds and stock never goes negative.
- Stock restoration checks prior movement records / order restoration flags inside the transaction to prevent duplicate restorations (TC-14).
