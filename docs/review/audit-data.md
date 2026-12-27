# Luna 6 data and authorization audit

Baseline 34e1b61 with local corrections in the working tree. No live or staging database was used. Database tests ran against SQLite in memory and a freshly created MySQL 8 container on a private network. The guest browser journey used only the isolated `127.0.0.1:8877` audit stack; its app container and `khalo_local` database were verified before applying the new migration.

## Evidence and commands

Run from the checkout with PHP and the installed dependencies.

- `APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=:memory: CACHE_STORE=array SESSION_DRIVER=array MAIL_MAILER=array php artisan test --compact` — latest full run before the final checkout preflight reports 254 passed, 2 failed (1,992 assertions); failures are a stale empty-cart text assertion and `/user/orders` calling `links()` on an Eloquent Collection. The guest cart, DataIntegrity, and cart/coupon focused suites pass after the final checkout fix: 25 tests, 1,156 assertions.
- `php tests/Support/data-audit-inventory.php` — generates the three inventories below using a newly migrated in-memory SQLite database. The script forces the connection to memory.
- `php artisan migrate --force`, `php artisan migrate:rollback --step=2 --force`, then `php artisan migrate --force` ran on the disposable MySQL 8 database. The guest merge migration was included in the rollback/reapply. DataIntegrity, product-variant admin, guest cart, and cart/coupon suites passed on that database: 29 tests, 1,202 assertions.
- `E2E_AUDIT_LOCAL=1 E2E_BASE_URL=http://127.0.0.1:8877 E2E_BROWSER_CHANNEL=chrome npx playwright test tests/e2e/guest-cart.spec.js --workers=1` — passed against the isolated local audit stack.

`CommerceRelationshipsTest` creates a connected synthetic graph, executes every declared relationship, and checks its target. Reflection fails if a declared relationship lacks a test entry. It checks an invalid reference against every FK and independently exercises each FK's actual delete rule with a cloned parent and child. Additional cases check snapshot values after renaming, variant and coupon deletion, protected history, plan nulling and distinct vendor orders. These tests cover database constraints rather than relying on model events.

`AuthorizationCoverageTest` checks policy decisions for two customers, admin, owner, suspended and timestamp-suspended accounts. It sends guest and customer requests to every admin route and guest and staff requests to every customer-role route, including both update verbs. It verifies all six owner-only routes reject an ordinary admin, owner read pages open after MFA, public blog reads remain available, legacy blog writes require MFA, and public review deletion respects ownership and verified staff MFA. It also checks city-scoped dashboard and inventory data, global cache isolation, lifecycle status fallback, and absence of Dusk authentication routes. The per-route sweep accepts 404 where binding may precede authorization. Browser and workflow evidence is recorded separately by the journey audits.

## Corrections and limitations

- Orders now restrict deletion of their customer, order lines restrict product deletion, status history restricts order deletion, and inventory movements restrict deletion of their product and actor. Historical rows survive direct SQL deletion attempts. The prior cascading rules could erase history. Both migrations have reversible delete rules and retain original column nullability.
- Subscription plans now have an FK with set-null deletion. The migration stops if existing orphaned plan IDs need review. It does not silently rewrite legacy data.
- Staff routes require MFA, owner-only routes include audit history, and legacy blog writes and staff review moderation require verified MFA. Ordinary customers can remove their own reviews. Dusk auto-discovery was disabled because its unauthenticated login route was registered outside production when development dependencies were installed.
- City-assigned admins are scoped on dashboard metrics, charts, recent records, top products, inventory, and user, product and order list statistics. User list statistics also respect the customer-only view for ordinary admins. Order list statistics use lifecycle status with a legacy fallback. The existing scope treats admins with no assigned city as global. City assignment derives from saved addresses and is therefore sensitive to changes by authorized actors. Staff cannot self-assign a city through the profile address endpoint.
- Polymorphic image and activity references have no database FK. Direct SQL or cascading parent deletion can leave polymorphic records behind. Activity records may intentionally outlive their subjects. Image cleanup across all deletion paths remains a gap.
- Product variants and inventory adjustments are now available on the product detail page. New products receive a default sellable variant, and opening stock is recorded with actor and reason. Nested mutation routes verify both the parent product city scope and that the variant belongs to that product. Stock changes require a reason, are applied atomically with their ledger row, and are bounded by the signed integer database range. Variant price modifiers are limited by their decimal column and the resulting price; product price edits are rejected if an existing modifier would produce a negative or overflowing total. The isolated browser flow created and edited a product and variant, adjusted stock with a reason, completed a customer checkout using that stock, and canceled the order.
- Guests can keep a session-only cart, change quantities, remove lines, and continue checkout after login or registration. Merge transactions lock rows in deterministic product/variant order, validate live product state, price and stock, and combine with existing customer lines atomically. A durable token and per-variant quantity watermark make repeat merges idempotent while preserving quantity deltas from a stale parallel guest request. Failed merges keep the session cart available for correction. Customer checkout routes still require an authenticated `user` role. The checkout summary validates live cart prices and availability, and shows subtotal, coupon discount and final total using the same coupon validation logic as order submission. The Chromium flow covered guest add/update/remove, re-add, registration and login merges into an existing cart, direct checkout handoff and a single merged line.
- Legacy `CouponProduct` has no corresponding table and no active application use was found. Coupons use `coupons.product_id`. Legacy `User::subscription` and `Product::coupon` are singular relations without matching uniqueness constraints, so multiple matching records can be ambiguous. They are not used for Phase 1 checkout.
- Historical snapshot columns are nullable for legacy rows. New checkout snapshots are covered by the journey tests. Existing legacy rows may lack snapshots and need a separate data review.
- Direct order deletion is rejected when status history exists. A manually inserted order without history can still be deleted at the database level. The admin endpoint rejects all deletion, and normal submissions create history.

## Permission coverage

| Control | Enforcement and evidence |
|---|---|
| Public browsing | Public product and blog read routes, active/published checks in controllers. Public reads covered by journey tests and blog regression. |
| Customer checkout and cart | `role:user`, cart ownership policy and locked checkout lookup. Route sweep rejects staff and guests. Customer journey tests exercise cross-account IDs. |
| Guest cart and handoff | Session-only variant/quantity state, live product/price/stock checks, merge token and quantity watermark, recovery on failed merge, and direct checkout intent after auth. GuestCartTest and isolated Chromium journey exercise add/update/remove, registration and merge; authenticated checkout remains role-gated. |
| Personal profile | Authenticated user only. Address update checks customer role and saves through that user's relation. Staff cannot self-assign a city. |
| Orders | Customer reads and cancellation check ownership. Staff lifecycle routes require role and MFA. City-scoped staff access is checked against the order. Submitted deletion is denied. |
| Products and inventory | Staff role and MFA. City-scoped product records and inventory list. Archival preserves submitted lines. |
| Customer management | Staff role and MFA. Controller protects staff records from ordinary admins. Owner-only promotion and staff management checks are covered by admin journey tests. |
| Staff, settings and audit | Six routes require owner role after staff MFA. All six deny ordinary admins. Three owner read pages pass with verified MFA. |
| Blog management | Staff role and MFA, with ownership or city checks where applicable. Legacy public resource writes also require MFA. |
| Review deletion | Own review or staff with verified MFA. Cross-customer and unverified staff requests receive 403 and leave the row intact. |
| Account suspension | Global web middleware invalidates suspended sessions. Separate authentication and admin tests cover the session flow. |

The application stores customer, administrator and owner roles as `user`, `admin` and `superadmin`. The legacy `vendor` role is denied customer and staff routes. Middleware inventory below records the effective route-level middleware. Controller and policy checks supplement it. The route sweep is a denial check, not proof of successful execution of every authorized mutation. The independent browser and HTTP journey reports provide that evidence where exercised.

## Database foreign keys (40)

| Child | Column | Parent | Delete |
|---|---|---|---|
| blog_reviews | user_id | users.id | set null |
| blog_reviews | blog_id | blogs.id | cascade |
| blogs | author_id | users.id | cascade |
| cart_items | variant_id | product_variants.id | cascade |
| cart_items | product_id | products.id | cascade |
| cart_items | cart_id | carts.id | cascade |
| carts | coupon_id | coupons.id | set null |
| carts | user_id | users.id | cascade |
| categories | parent_id | categories.id | set null |
| coupon_redemptions | order_id | orders.id | cascade |
| coupon_redemptions | user_id | users.id | cascade |
| coupon_redemptions | coupon_id | coupons.id | cascade |
| coupons | product_id | products.id | set null |
| guest_cart_merges | user_id | users.id | cascade |
| inventory_movements | created_by | users.id | restrict |
| inventory_movements | variant_id | product_variants.id | set null |
| inventory_movements | product_id | products.id | restrict |
| order_items | product_id | products.id | restrict |
| order_items | order_id | orders.id | cascade |
| order_items | vendor_id | vendors.id | set null |
| order_items | variant_id | product_variants.id | set null |
| order_status_history | order_id | orders.id | restrict |
| order_status_history | changed_by | users.id | set null |
| orders | user_id | users.id | restrict |
| orders | approved_by | users.id | set null |
| orders | rejected_by | users.id | set null |
| orders | canceled_by | users.id | set null |
| orders | coupon_id | coupons.id | set null |
| product_reviews | product_id | products.id | cascade |
| product_reviews | user_id | users.id | cascade |
| product_variants | product_id | products.id | cascade |
| products | category_id | categories.id | cascade |
| products | vendor_id | vendors.id | set null |
| store_settings | updated_by | users.id | set null |
| subscriptions | plan_id | plans.id | set null |
| subscriptions | user_id | users.id | cascade |
| user_addresses | user_id | users.id | cascade |
| vendors | user_id | users.id | cascade |
| wishlists | product_id | products.id | cascade |
| wishlists | user_id | users.id | cascade |

## Eloquent relations (73)

| Model | Method | Type | Target |
|---|---|---|---|
| ActivityLog | trackable | MorphTo | polymorphic |
| ActivityLog | causer | MorphTo | polymorphic |
| Blog | author | BelongsTo | User |
| Blog | coverImage | MorphOne | Image |
| Blog | detailImages | MorphMany | Image |
| Blog | reviews | HasMany | BlogReview |
| Blog | image | MorphOne | Image |
| BlogReview | blog | BelongsTo | Blog |
| BlogReview | user | BelongsTo | User |
| Cart | user | BelongsTo | User |
| Cart | coupon | BelongsTo | Coupon |
| Cart | items | HasMany | CartItem |
| CartItem | cart | BelongsTo | Cart |
| CartItem | product | BelongsTo | Product |
| CartItem | variant | BelongsTo | ProductVariant |
| Category | parent | BelongsTo | Category |
| Category | children | HasMany | Category |
| Category | products | HasMany | Product |
| Coupon | product | BelongsTo | Product |
| CouponRedemption | coupon | BelongsTo | Coupon |
| CouponRedemption | user | BelongsTo | User |
| CouponRedemption | order | BelongsTo | Order |
| Image | imageable | MorphTo | polymorphic |
| InventoryMovement | product | BelongsTo | Product |
| InventoryMovement | variant | BelongsTo | ProductVariant |
| InventoryMovement | createdByUser | BelongsTo | User |
| Order | user | BelongsTo | User |
| Order | coupon | BelongsTo | Coupon |
| Order | items | HasMany | OrderItem |
| Order | products | BelongsToMany | Product |
| Order | vendor | HasOneThrough | Vendor |
| Order | vendors | BelongsToMany | Vendor |
| Order | statusHistory | HasMany | OrderStatusHistory |
| OrderItem | order | BelongsTo | Order |
| OrderItem | product | BelongsTo | Product |
| OrderItem | variant | BelongsTo | ProductVariant |
| OrderItem | vendor | BelongsTo | Vendor |
| OrderStatusHistory | order | BelongsTo | Order |
| OrderStatusHistory | changedByUser | BelongsTo | User |
| OrderStatusHistory | changer | BelongsTo | User |
| Plan | subscriptions | HasMany | Subscription |
| Product | category | BelongsTo | Category |
| Product | variants | HasMany | ProductVariant |
| Product | productReviews | HasMany | ProductReview |
| Product | coupon | HasOne | Coupon |
| Product | vendor | BelongsTo | Vendor |
| Product | image | MorphOne | Image |
| Product | images | MorphMany | Image |
| Product | orderItems | HasMany | OrderItem |
| Product | inventoryMovements | HasMany | InventoryMovement |
| Product | orders | BelongsToMany | Order |
| Product | wishlists | HasMany | Wishlist |
| ProductReview | user | BelongsTo | User |
| ProductReview | product | BelongsTo | Product |
| ProductVariant | product | BelongsTo | Product |
| Subscription | user | BelongsTo | User |
| Subscription | plan | BelongsTo | Plan |
| User | addresses | HasMany | UserAddress |
| User | vendor | HasOne | Vendor |
| User | cart | HasOne | Cart |
| User | orders | HasMany | Order |
| User | subscription | HasOne | Subscription |
| User | wishlists | HasMany | Wishlist |
| User | productReviews | HasMany | ProductReview |
| User | blogs | HasMany | Blog |
| User | images | MorphMany | Image |
| UserAddress | user | BelongsTo | User |
| Vendor | user | BelongsTo | User |
| Vendor | products | HasMany | Product |
| Vendor | image | MorphOne | Image |
| Vendor | orders | HasManyThrough | Order |
| Wishlist | user | BelongsTo | User |
| Wishlist | product | BelongsTo | Product |

## Registered routes (126 entries)

The web group also includes EnsureAccountActive globally. Framework middleware inside web is not expanded here.

| Method | URI | Name | Route middleware |
|---|---|---|---|
| GET | / | index | web |
| GET | about | about | web |
| GET | admin/activity-logs | admin.activity-logs.index | web, auth, role:admin, EnsureMfaVerified, RequireOwnerRole |
| GET | admin/blogs/create | admin.blogs.create | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/blogs/{blog}/edit | admin.blogs.edit | web, auth, role:admin, EnsureMfaVerified |
| DELETE | admin/blogs/{blog} | admin.blogs.destroy | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/blogs/{blog} | admin.blogs.show | web, auth, role:admin, EnsureMfaVerified |
| PUT / PATCH | admin/blogs/{blog} | admin.blogs.update | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/blogs | admin.blogs.index | web, auth, role:admin, EnsureMfaVerified |
| POST | admin/blogs | admin.blogs.store | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/categories/create | admin.categories.create | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/categories/{category}/edit | admin.categories.edit | web, auth, role:admin, EnsureMfaVerified |
| DELETE | admin/categories/{category} | admin.categories.destroy | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/categories/{category} | admin.categories.show | web, auth, role:admin, EnsureMfaVerified |
| PUT / PATCH | admin/categories/{category} | admin.categories.update | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/categories | admin.categories.index | web, auth, role:admin, EnsureMfaVerified |
| POST | admin/categories | admin.categories.store | web, auth, role:admin, EnsureMfaVerified |
| POST | admin/check-email | admin.check.email | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/coupons/create | admin.coupons.create | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/coupons/{coupon}/edit | admin.coupons.edit | web, auth, role:admin, EnsureMfaVerified |
| DELETE | admin/coupons/{coupon} | admin.coupons.destroy | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/coupons/{coupon} | admin.coupons.show | web, auth, role:admin, EnsureMfaVerified |
| PUT / PATCH | admin/coupons/{coupon} | admin.coupons.update | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/coupons | admin.coupons.index | web, auth, role:admin, EnsureMfaVerified |
| POST | admin/coupons | admin.coupons.store | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/dashboard | admin.dashboard | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/inventory | admin.inventory.index | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/mfa/challenge | admin.mfa.challenge | web, auth, role:admin |
| POST | admin/mfa/confirm | admin.mfa.confirm | web, auth, role:admin, throttle:10,1 |
| POST | admin/mfa/disable | admin.mfa.disable | web, auth, role:admin, EnsureMfaVerified, throttle:10,1 |
| POST | admin/mfa/recovery-codes | admin.mfa.recovery.regenerate | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/mfa/setup | admin.mfa.setup | web, auth, role:admin |
| POST | admin/mfa/verify | admin.mfa.verify | web, auth, role:admin |
| POST | admin/orders/{id}/advance | admin.orders.advance | web, auth, role:admin, EnsureMfaVerified |
| POST | admin/orders/{id}/approve | admin.orders.approve | web, auth, role:admin, EnsureMfaVerified |
| POST | admin/orders/{id}/cancel | admin.orders.cancel | web, auth, role:admin, EnsureMfaVerified |
| POST | admin/orders/{id}/reject | admin.orders.reject | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/orders/{order}/edit | admin.orders.edit | web, auth, role:admin, EnsureMfaVerified |
| DELETE | admin/orders/{order} | admin.orders.destroy | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/orders/{order} | admin.orders.show | web, auth, role:admin, EnsureMfaVerified |
| PUT / PATCH | admin/orders/{order} | admin.orders.update | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/orders | admin.orders.index | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/owner/settings | admin.owner.settings.index | web, auth, role:admin, EnsureMfaVerified, RequireOwnerRole |
| PUT | admin/owner/settings | admin.owner.settings.update | web, auth, role:admin, EnsureMfaVerified, RequireOwnerRole |
| PATCH | admin/owner/staff/{id}/toggle-status | admin.owner.staff.toggle-status | web, auth, role:admin, EnsureMfaVerified, RequireOwnerRole |
| GET | admin/owner/staff | admin.owner.staff.index | web, auth, role:admin, EnsureMfaVerified, RequireOwnerRole |
| POST | admin/owner/staff | admin.owner.staff.store | web, auth, role:admin, EnsureMfaVerified, RequireOwnerRole |
| GET | admin/products/create | admin.products.create | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/products/{product}/edit | admin.products.edit | web, auth, role:admin, EnsureMfaVerified |
| PATCH | admin/products/{product}/variants/{variant}/stock | admin.products.variants.stock | web, auth, role:admin, EnsureMfaVerified |
| PUT | admin/products/{product}/variants/{variant} | admin.products.variants.update | web, auth, role:admin, EnsureMfaVerified |
| POST | admin/products/{product}/variants | admin.products.variants.store | web, auth, role:admin, EnsureMfaVerified |
| DELETE | admin/products/{product} | admin.products.destroy | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/products/{product} | admin.products.show | web, auth, role:admin, EnsureMfaVerified |
| PUT / PATCH | admin/products/{product} | admin.products.update | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/products | admin.products.index | web, auth, role:admin, EnsureMfaVerified |
| POST | admin/products | admin.products.store | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/users/create | admin.users.create | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/users/{user}/edit | admin.users.edit | web, auth, role:admin, EnsureMfaVerified |
| DELETE | admin/users/{user} | admin.users.destroy | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/users/{user} | admin.users.show | web, auth, role:admin, EnsureMfaVerified |
| PUT / PATCH | admin/users/{user} | admin.users.update | web, auth, role:admin, EnsureMfaVerified |
| GET | admin/users | admin.users.index | web, auth, role:admin, EnsureMfaVerified |
| POST | admin/users | admin.users.store | web, auth, role:admin, EnsureMfaVerified |
| GET | blogs/create | blogs.create | web, auth, role:admin, EnsureMfaVerified |
| DELETE | blogs/reviews/{review} | blogs.reviews.destroy | web, auth |
| GET | blogs/{blog}/edit | blogs.edit | web, auth, role:admin, EnsureMfaVerified, check_blog |
| POST | blogs/{blog}/rate | blogs.rate | web, auth |
| DELETE | blogs/{blog} | blogs.destroy | web, auth, role:admin, EnsureMfaVerified, check_blog |
| GET | blogs/{blog} | blogs.show | web |
| PUT / PATCH | blogs/{blog} | blogs.update | web, auth, role:admin, EnsureMfaVerified, check_blog |
| GET | blogs | blogs.index | web |
| POST | blogs | blogs.store | web, auth, role:admin, EnsureMfaVerified |
| GET | cart/checkout | guest.cart.checkout | web |
| DELETE | cart/items/{variantId} | guest.cart.items.destroy | web |
| PATCH | cart/items/{variantId} | guest.cart.items.update | web |
| POST | cart/items | guest.cart.items.store | web |
| POST | cart/merge | guest.cart.merge | web, auth, role:user |
| GET | cart | guest.cart.index | web |
| GET | confirm-password | password.confirm | web, auth |
| POST | confirm-password | — | web, auth |
| GET | contact | contact | web |
| POST | email/verification-notification | verification.send | web, auth, throttle:6,1 |
| GET | faq | faq | web |
| GET | forgot-password | password.request | web, guest |
| POST | forgot-password | password.email | web, guest |
| GET | login | login | web, guest |
| POST | login | — | web, guest |
| POST | logout | logout | web, auth |
| PUT | password | password.update | web, auth |
| GET | policy | — | web |
| GET | products/search | product.search | web |
| POST | products/{product}/review | products.review.store | web, auth, role:user |
| POST | products/{product}/wishlist | products.wishlist.add | web, auth, role:user |
| GET | products/{product} | products.show | web |
| GET | products | products.index | web |
| DELETE | profile/delete | profile.destroy | web, auth |
| GET | profile/edit | profile.edit | web, auth |
| PATCH | profile/update-address | profile.updateAddress | web, auth |
| PATCH | profile/update-personal | profile.updatePersonal | web, auth |
| GET | register | register | web, guest |
| POST | register | — | web, guest |
| GET | reset-password/{token} | password.reset | web, guest |
| POST | reset-password | password.store | web, guest |
| GET | storage/{path} | storage.local | — |
| PUT | storage/{path} | storage.local.upload | — |
| GET | up | — | — |
| DELETE | user/cart/coupon | user.cart.coupon.remove | web, auth, role:user |
| POST | user/cart/coupon | user.cart.coupon.apply | web, auth, role:user |
| DELETE | user/cart/{id} | user.cart.item.delete | web, auth, role:user |
| PUT | user/cart/{id} | user.cart.update | web, auth, role:user |
| GET | user/cart | user.cart | web, auth, role:user |
| POST | user/cart | user.cart.store | web, auth, role:user |
| POST | user/checkout/{id}/coupon | user.checkout.coupon | web, auth, role:user |
| GET | user/checkout/{id} | user.checkout | web, auth, role:user |
| POST | user/checkout/{id} | user.checkout.store | web, auth, role:user |
| GET | user/choes-variant | user.chose.variant | web, auth, role:user |
| GET | user/dashboard | user.dashboard | web, auth, role:user |
| GET | user/order-details/{id} | user.order-details | web, auth, role:user |
| POST | user/orders/{id}/cancel | user.orders.cancel | web, auth, role:user |
| GET | user/orders/{id}/tracking | user.orders.tracking | web, auth, role:user |
| GET | user/orders | user.orders | web, auth, role:user |
| DELETE | user/wishlist | user.wishlist.delete | web, auth, role:user |
| GET | user/wishlist | user.wishlist | web, auth, role:user |
| GET | verify-email/{id}/{hash} | verification.verify | web, auth, signed, throttle:6,1 |
| GET | verify-email | verification.notice | web, auth |
