# Phase 1 Correction Report — Khalo E-commerce

This report documents the corrections applied on branch `sprint-phase1-corrections` in response to the independent architectural and business-logic review of PRs #1–#5.

## Corrected P0 Findings

1. **Migration rollback failure (`orders_lifecycle_status_index`)**: Updated `2026_12_22_000001_create_phase1_commerce_tables.php` to explicitly drop `orders_lifecycle_status_index`, `orders_idempotency_key_unique`, and `product_variants_sku_unique` prior to dropping their columns (SQLite safe).
2. **Checkout lifecycle initialization**: Updated `SubmitOrderAction` to initialize `lifecycle_status = awaiting_approval`, set `stock_deducted_at`, persist `address_snapshot`, keep `payment_method` nullable and `payment_status = unpaid`, write one authoritative `OrderStatusHistory` record, and dispatch post-commit Arabic notifications.
3. **Mandatory payment removal**: Made `payment_method` nullable in `CheckoutRequest.php` and removed the payment `<select>` from `resources/views/user/checkout.blade.php`, replacing it with the Arabic deferred-payment notice (`TC-20`).
4. **Duplicate order history prevention**: Added `$skipObserverHistory` flag to `App\Models\Order`, respected it inside `OrderObserver`, and enabled it across `SubmitOrderAction`, `ApproveOrderAction`, `RejectOrderAction`, `CancelOrderAction`, and `AdvanceOrderStatusAction`.
5. **Legacy admin order bypasses**: Blocked permanent deletion of submitted orders (`403`) in `Admin\OrderController::destroy()` and `OrderPolicy::delete()` (`TC-22`), and blocked direct `status` and financial column mutations inside `Admin\OrderController::update()`.
6. **Authorization & session invalidation**: Registered `EnsureAccountActive` in the `web` middleware group in `bootstrap/app.php` (`TC-19`), and hardened `Admin\UserController` so only the Owner (`superadmin`) can provision, promote, modify, or remove administrative/owner accounts (`TC-21`).

## Corrected P1 Findings

- **Coupons**: Integrated `CouponValidationService` directly inside `SubmitOrderAction` with transactional redemption and automatic release on rejection/cancellation.
- **Arabic RTL UI**: Wired deferred-payment checkout (`user/checkout.blade.php`), customer cancellation before approval (`user/order-details.blade.php`), and admin approve/reject/cancel/advance controls + status history table (`admin/orders/show.blade.php`).
- **Acceptance test suite**: Expanded `tests/Feature/Phase1/OrderLifecycleAcceptanceTest.php` to exercise real HTTP cart→checkout→cancel/approve/reject/delete flows across `TC-01`–`TC-22`.
