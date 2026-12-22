# Phase 1 Architecture Decisions

- **Modular Laravel Monolith:** Controllers → Form Requests & Policies → Actions & Services → Models → Post-commit Notifications. No microservices or event sourcing.
- **Persistent Cart Cutover:** Active customer carts live in `carts`/`cart_items` with integer `unit_price_piastres`. Legacy unsubmitted pending `orders` are migrated idempotently without destructive deletion.
- **Authoritative Lifecycle:** Single `lifecycle_status` state machine (`awaiting_approval` → `preparing` → `ready_for_delivery` → `shipped` → `delivered`, plus `canceled` / `rejected`). `OrderObserver` respects `$order->skipObserverHistory` to prevent duplicate history entries.
- **Deferred Payment Boundary:** `payment_method` is nullable, COD is never assumed, and `payment_status` stays `unpaid`.
- **Standard-Library RFC 6238 TOTP MFA:** Implemented in `App\Services\MfaService` using `random_bytes()`, `hash_hmac('sha1', ...)`, `hash_equals()`, Laravel `'encrypted'` casts, and bcrypt-hashed recovery codes so no extra Composer dependency is required.
- **Integer-Piastre Monetary Math:** Coupon percentages use integer basis points (`intdiv($subtotalPiastres * $basisPoints, 10000)`) to eliminate floating-point drift.
