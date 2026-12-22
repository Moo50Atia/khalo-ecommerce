# What Khalo can reuse

This review assumes a single brand selling physical products from one stock pool. The original GitHub repository had no published release. “Present” below means a code path exists. Only the checks in [testing](testing.md) have been verified.

| Area | Marketplace source | Khalo copy and remaining work |
| --- | --- | --- |
| Accounts | Customer and vendor signup, login, reset, profile, addresses | Signup now assigns customer only. Login and registration checks pass. Fix password reset against the missing remember_token column. Decide if guests can buy. |
| Seller operations | Vendor portal, products, stock, orders, plans and subscriptions | Removed those endpoints, dedicated screens and associated endpoint tests. Shared models, seeders, policies, stored procedures and dashboard metrics still include vendor concepts. Move variant and stock editing into brand admin. |
| Catalog | Categories, products, variants, images, search, reviews and wishlist | Keep the structure. Product creation omits required price and category. Product.vendor targets vendors while products.vendor_id and order_items.vendor_id reference users. Replace seller ownership with brand-managed inventory before importing products. |
| Cart | Signed-in customer with a pending order and order items | Cart template has scripts but lacks item controls. Scope edits to the owner's pending cart, validate variant membership and positive quantities, and calculate prices on the server. |
| Checkout | Address validation, payment method selection in backend and order update | Checkout view lacks a form. Two GET routes share a name and one omits the required ID. OrderPolicy denies the customer update used for checkout. Introduce a dedicated checkout action for an owned pending cart. |
| Money | Coupon administration, discount and shipping fields, payment status | Define currency, rounding, eligible items, coupon limits, delivery zones and tax treatment. Present the complete total before submission. No working gateway or reconciliation flow was established. |
| Inventory | Variant quantities, movement records and admin inventory listing | Reserve atomically, expire holds and release stock once on cancellation. Keep an auditable reason for manual adjustments. |
| Fulfillment | Admin orders, status history and customer-scoped tracking query | Align canceled in the schema with cancelled in OrderService and resolve the unsupported completed state. Separate payment and fulfillment, retain purchase snapshots, send receipts and shipment updates. |
| After sale | Refunded status exists | Define return eligibility, exchanges, partial refunds, inspections and restocking. Preserve order records when products or accounts are removed. Existing cascading deletes require review. |
| Brand | Blog, policy, about, contact and FAQ routes | Verify rendered pages, support channel, language, photography, mobile usability and delivery and return copy. Defer additional content and loyalty features. |

## Recommended order of work

1. **Make one product sellable.** An administrator can create a priced SKU, attach images, set stock and publish it without choosing a vendor. A shopper sees only published options.
2. **Complete one purchase.** Show the cart and final totals. Commit stock and an immutable order exactly once, even on retry. Confirm the customer can only view their own orders. Start with one approved payment method.
3. **Run the shop.** Staff can pack, dispatch, cancel and resolve a return. Stock, customer messages and payment records agree after each transition.
4. **Prove readiness.** Pass the [security checks](security.md), run the [test plan](testing.md) on the intended database and rehearse recovery before launch.

## Decisions for the owner

- Which products and options will launch, and can sold-out products be backordered?
- Which regions, currency, languages, delivery charges and tax rules apply?
- Should customers buy as guests? Which payment methods and settlement process will be supported?
- Who can adjust stock, change prices and approve refunds? What is the return window?

## Code evidence

[Signup](../app/Http/Controllers/Auth/RegisteredUserController.php) · [Admin products](../app/Http/Controllers/Admin/ProductController.php) · [Product ownership](../app/Models/Product.php) · [Schema](../database/migrations) · [Customer routes](../routes/user.php) · [Cart](../resources/views/user/cart.blade.php) · [Checkout](../resources/views/user/checkout.blade.php) · [Order controller](../app/Http/Controllers/HandleOrdersControler.php) · [Order policy](../app/Policies/OrderPolicy.php) · [Order service](../app/Services/OrderService.php)
