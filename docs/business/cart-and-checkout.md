# Cart, Pricing, Promotions & Checkout — Khalo E-commerce

## Authenticated Cart

- Visitors may browse and search the catalog without signing in.
- Adding items to the cart, managing wishlists, and checking out require authentication; unauthenticated attempts redirect to login and return the user to their intended action (TC-01).
- Cart contents persist across logout and subsequent login.
- Cart validates variant availability and notifies the customer if an item becomes unavailable or if its price changed since it was added.

## Server-Authoritative Pricing (Integer Piastres)

```text
Products subtotal
− Product discounts
− Coupon discount
────────────────────
Current order subtotal
```

- All math is performed server-side in integer piastres (`EGP * 100`). Client-submitted prices or totals are ignored (TC-04).
- Shipping fees, payment fees, and tax adjustments remain configurable extension points; the storefront clearly notes any unfinalized fees.

## Coupons

- Fixed-value or percentage discounts, one coupon per order.
- Enforces activation/expiration dates (TC-15), global usage caps, per-customer usage caps, minimum order thresholds, product scoping, and enabled/disabled state.
- Coupon redemption is recorded transactionally at checkout and released if the order is canceled before dispatch.

## Checkout & Deferred Payment

- Captures customer name, Egyptian phone number, email, governorate, city/district, street, building number, optional floor/apartment, address instructions, and customer notes.
- Re-validates all variants, stock, and prices; requires explicit confirmation if prices changed.
- Enforces idempotency key / duplicate-submission protection so double-submits create only one order (TC-05).
- **Payment is officially deferred in Phase 1**: unapproved payment methods are hidden, payment fields remain nullable, orders are never auto-marked paid, and signed-in customers submit order requests directly for manual admin approval (TC-20).
