# Storefront and operations references

Three read-only Gemini Helium High research sessions covered commerce, security and testing. They used public sources in empty workspaces. These notes apply the findings to the local Laravel 12 copy. No third-party commerce package was added.

| Decision | Reference | What to review for Khalo |
| --- | --- | --- |
| Build the cart and checkout | [Baymard checkout research](https://baymard.com/research/checkout-usability) | Sketch the mobile path from variant selection to confirmation. Make delivery cost visible early, preserve entered data after errors and make guest checkout easy to find if approved. |
| Separate carts from placed orders | [Lunar](https://github.com/lunarphp/lunar) | Compare its cart, order line and transaction models to Khalo's pending orders. Specify which price, SKU and address fields must remain unchanged after sale. |
| Design staff workflows | [Bagisto](https://github.com/bagisto/bagisto) | Walk through invoice, shipment and refund handling. Keep one stock location initially and omit seller onboarding, commissions and payouts. |
| Handle asynchronous payment | [Stripe fulfillment guide](https://docs.stripe.com/checkout/fulfillment) | Use as a design example. A paid event delivered twice must produce one dispatch. Delayed or failed payment must leave fulfillment on hold. Provider selection remains open. |

For the review, compare one scenario across these references. A shopper selects the last available size, sees shipping, submits twice and later requests a return. The expected result is one order, one stock deduction and a traceable refund or cancellation.

## Single-brand requirements from the commerce review

Gemini's commerce review also considered [Aimeos](https://github.com/aimeos/aimeos-laravel) for complex catalogs and ERP integration. For Khalo, use Lunar to review data boundaries and Bagisto to review day-to-day staff operations. Keep the current codebase. Revisit Aimeos only if product scale or integration needs justify the cost.

| Journey | Expected behavior | Evidence for acceptance |
| --- | --- | --- |
| Find a product | One page groups available options with photos, price, stock and delivery terms. Hide unpublished products. | Browse, search and direct links agree on availability. |
| Change a cart | Customers can change quantities or remove their own lines while the cart is open. | Reopening the cart shows server-calculated amounts. Invalid combinations leave totals intact. |
| Submit an order | Show the final price including delivery, discounts and taxes. Retain valid input on errors. Offer guest checkout in a later phase. | A retry returns the same purchase outcome. A stale price requires confirmation. |
| Collect payment | Separate placed, paid and dispatched states. Cash on delivery needs collection reconciliation. | Unverified online payments never release goods. A retry cannot double-charge. |
| Dispatch | Staff see the purchased SKU, address and price as they were at purchase. | Later catalog changes leave receipts unchanged. Every transition has an actor and time. |
| Cancel or return | Check eligibility, reason and amount before accepting a return. Track receipt of goods and refund separately. | Restock only once after inspection. Total refunds never exceed the captured payment. |

### Scope of the stabilization pass

Repair existing routes, policies, data integrity and tests. Preserve the single-brand boundary. Do not reopen vendor or subscription endpoints to satisfy obsolete expectations. Guest checkout, gateway integration, carrier automation and returns remain roadmap items. Before implementation the owner should confirm currency, shipping regions, tax treatment, payment provider and return window. See the [source comparison](store-review.md) for the original gaps.
