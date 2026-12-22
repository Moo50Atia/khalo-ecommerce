# Phase 1 Requirements Traceability — Khalo E-commerce

| Requirement | Implementation Files | Test Coverage | Status |
|---|---|---|---|
| Guest checkout redirects to login (`TC-01`) | `routes/user.php`, `RoleMiddleware` | `OrderLifecycleAcceptanceTest` | IMPLEMENTED BUT UNVERIFIED (pending CI run) |
| Order awaiting approval on checkout (`TC-02`, `TC-20`) | `SubmitOrderAction`, `CheckoutRequest`, `user/checkout.blade.php` | `OrderLifecycleAcceptanceTest` | IMPLEMENTED BUT UNVERIFIED (pending CI run) |
| Unavailable variant rejected (`TC-03`) | `AddToCartAction`, `SubmitOrderAction` | `OrderLifecycleAcceptanceTest` | IMPLEMENTED BUT UNVERIFIED (pending CI run) |
| Server-authoritative integer-piastre pricing (`TC-04`) | `CalculateOrderTotalsAction`, `AddToCartAction` | `OrderLifecycleAcceptanceTest` | IMPLEMENTED BUT UNVERIFIED (pending CI run) |
| Duplicate checkout protection (`TC-05`) | `SubmitOrderAction`, `orders.idempotency_key` | `OrderLifecycleAcceptanceTest` | IMPLEMENTED BUT UNVERIFIED (pending CI run) |
| Customer cancel before approval (`TC-06`, `TC-14`) | `CancelOrderAction`, `OrderCancellationController`, `RestoreOrderStockAction` | `OrderLifecycleAcceptanceTest` | IMPLEMENTED BUT UNVERIFIED (pending CI run) |
| Customer cancel blocked after approval (`TC-07`) | `CancelOrderAction`, `OrderStatus::canCustomerCancel()` | `OrderLifecycleAcceptanceTest` | IMPLEMENTED BUT UNVERIFIED (pending CI run) |
| Admin cancel pre-dispatch (`TC-08`) | `CancelOrderAction`, `OrderLifecycleController` | `OrderLifecycleAcceptanceTest` | IMPLEMENTED BUT UNVERIFIED (pending CI run) |
| Admin reject with stock restore (`TC-09`) | `RejectOrderAction`, `OrderLifecycleController` | `OrderLifecycleAcceptanceTest` | IMPLEMENTED BUT UNVERIFIED (pending CI run) |
| Customer order/cart isolation (`TC-10`, `TC-11`) | `OrderPolicy`, `CartPolicy`, `OrderController`, `CartController` | `OrderLifecycleAcceptanceTest` | IMPLEMENTED BUT UNVERIFIED (pending CI run) |
| Concurrent approval/cancel & last-unit lock (`TC-12`, `TC-13`) | `ApproveOrderAction`, `CancelOrderAction`, `SubmitOrderAction` (`lockForUpdate`) | `OrderLifecycleAcceptanceTest` | IMPLEMENTED BUT UNVERIFIED (pending MySQL lock test) |
| Expired coupon rejected (`TC-15`) | `CouponValidationService`, `SubmitOrderAction` | `OrderLifecycleAcceptanceTest` | IMPLEMENTED BUT UNVERIFIED (pending CI run) |
| Historical product/address snapshots (`TC-16`, `TC-17`) | `SubmitOrderAction`, `orders.address_snapshot` | `OrderLifecycleAcceptanceTest` | IMPLEMENTED BUT UNVERIFIED (pending CI run) |
| Notification failure isolation (`TC-18`) | `OrderNotificationService`, `notification_logs` | `OrderLifecycleAcceptanceTest` | IMPLEMENTED BUT UNVERIFIED (pending CI run) |
| Suspended account session invalidation (`TC-19`) | `EnsureAccountActive`, `bootstrap/app.php` | `OrderLifecycleAcceptanceTest` | IMPLEMENTED BUT UNVERIFIED (pending CI run) |
| Owner-only ops protection (`TC-21`) | `RequireOwnerRole`, `Admin\UserController`, `Owner\*` | `OrderLifecycleAcceptanceTest` | IMPLEMENTED BUT UNVERIFIED (pending CI run) |
| Submitted order deletion denied (`TC-22`) | `Admin\OrderController::destroy()`, `OrderPolicy::delete()` | `OrderLifecycleAcceptanceTest` | IMPLEMENTED BUT UNVERIFIED (pending CI run) |
| Payment gateway, shipping, returns/refunds | Deferred per business plan | N/A | INTENTIONALLY DEFERRED |
