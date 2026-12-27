# Mandatory Acceptance Scenarios — Khalo E-commerce

| ID | Scenario | Expected Result |
|---|---|---|
| TC-01 | Guest attempts checkout | Redirect to login and return to intended action |
| TC-02 | Customer purchases available variant | Order created in `awaiting_approval`; stock deducted |
| TC-03 | Customer selects unavailable variant | Purchase rejected cleanly |
| TC-04 | Customer submits tampered price | Server calculates authoritative price in piastres |
| TC-05 | Customer submits checkout twice | Idempotency ensures exactly one order is created |
| TC-06 | Customer cancels before approval | Order becomes `canceled`; stock restored once |
| TC-07 | Customer cancels after approval | Cancellation denied (`403` / `422`) |
| TC-08 | Admin cancels during preparation | Order becomes `canceled`; stock restored once |
| TC-09 | Admin rejects submitted order | Order becomes `rejected`; stock restored once |
| TC-10 | Customer accesses another customer's order | Access denied (`403`) |
| TC-11 | Customer modifies another customer's cart | Access denied (`403`) |
| TC-12 | Admin approval & customer cancellation overlap | Locked transaction allows exactly one valid transition |
| TC-13 | Two customers purchase the last unit | Row lock ensures one order succeeds and one is rejected |
| TC-14 | Cancellation submitted twice | Stock restored exactly once |
| TC-15 | Expired coupon applied | Coupon rejected |
| TC-16 | Product archived after purchase | Historical order item snapshot remains intact |
| TC-17 | Customer edits saved address after order | Existing order address snapshot remains unchanged |
| TC-18 | Notification delivery fails | Order and inventory remain committed; failure logged for retry |
| TC-19 | Suspended account attempts access | Access denied and session invalidated |
| TC-20 | Checkout submitted without payment gateway | Order request succeeds in `awaiting_approval` |
| TC-21 | Admin accesses owner-only operation | Access denied (`403`) |
| TC-22 | Admin attempts to delete submitted order | Operation denied |
