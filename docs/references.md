# Storefront and operations references

Three read-only Gemini Helium High research sessions covered commerce, security and testing. They used public sources in empty workspaces. These notes apply the findings to the local Laravel 12 copy. No third-party commerce package was added.

| Decision | Reference | What to review for Khalo |
| --- | --- | --- |
| Build the cart and checkout | [Baymard checkout research](https://baymard.com/research/checkout-usability) | Sketch the mobile path from variant selection to confirmation. Make delivery cost visible early, preserve entered data after errors and make guest checkout easy to find if approved. |
| Separate carts from placed orders | [Lunar](https://github.com/lunarphp/lunar) | Compare its cart, order line and transaction models to Khalo's pending orders. Specify which price, SKU and address fields must remain unchanged after sale. |
| Design staff workflows | [Bagisto](https://github.com/bagisto/bagisto) | Walk through invoice, shipment and refund handling. Keep one stock location initially and omit seller onboarding, commissions and payouts. |
| Handle asynchronous payment | [Stripe fulfillment guide](https://docs.stripe.com/checkout/fulfillment) | Use as a design example. A paid event delivered twice must produce one dispatch. Delayed or failed payment must leave fulfillment on hold. Provider selection remains open. |

For the review, compare one scenario across these references. A shopper selects the last available size, sees shipping, submits twice and later requests a return. The expected result is one order, one stock deduction and a traceable refund or cancellation.
