# PR 6 storefront and admin UX QA handoff

## Start here

Check out the latest `sprint-phase1-corrections` branch for PR #6. Fetch the branch and use a fast-forward pull in a clean checkout. Review the working tree before testing and preserve any local changes. Start with the guest cart and coupon checkout journeys in the isolated audit stack. CI runs the full suite.

The UX pass covers Arabic and right-to-left layouts, shared navigation, responsive forms, clearer messages, branded image fallbacks, Egyptian pound formatting, guest shopping, and checkout totals. Admin coverage and evidence are in [ux-admin.md](ux-admin.md). Data and authorization coverage are in [audit-data.md](audit-data.md).

## Isolated environment

From the checkout, install dependencies and build assets if needed. If the isolated audit stack is already running on port 8877, use its existing Compose file and private environment file. Do not run the setup script against the same ports. For a fresh isolated environment, use the commands below.

```sh
composer install --no-interaction --prefer-dist
npm ci
npm run build
sh docker/audit/setup.sh
```

The audit Compose project runs the app at `http://127.0.0.1:8877`, Mailpit at `http://127.0.0.1:18877`, and MySQL 8 in its own volume. The setup script creates a private environment file if missing and builds the app. Set `KHALO_AUDIT_ENV` to an existing private environment file when using a custom location. The default is `${XDG_CONFIG_HOME:-$HOME/.config}/khalo-customer-audit/env`. Keep that file private and do not paste its contents into reports.

The image startup runs migrations and the local seed script. The seed creates synthetic users, products, variants and the `LOCAL10` coupon on a fresh audit database. Existing seed data is retained on restart. Check health and migration status before browser tests.

```sh
audit_env="${KHALO_AUDIT_ENV:-${XDG_CONFIG_HOME:-$HOME/.config}/khalo-customer-audit/env}"
docker compose --env-file "$audit_env" -f docker/audit/compose.yaml ps
docker compose --env-file "$audit_env" -f docker/audit/compose.yaml exec -T app php artisan migrate:status
```

An existing audit stack may use `/tmp/khalo-audit-20261226/compose.yaml` and its private `.env` instead. Confirm its app URL is port 8877 and its database is `khalo_local` on service `db` before using it. It may bind-mount source. Rebuild the app after source, dependency, asset or migration changes, keeping the database and upload volumes. Use the Compose file and environment file belonging to that stack. Do not use staging or production for these checks.

Browser tests use `E2E_AUDIT_LOCAL=1` and `E2E_BASE_URL=http://127.0.0.1:8877`. Install Playwright Chromium with `npx playwright install chromium`, or use `E2E_BROWSER_CHANNEL=chrome` when system Chrome is installed. Staff tests also need `E2E_ADMIN_AUDIT=1`, `E2E_AUDIT_ADMIN_EMAIL`, `E2E_AUDIT_ADMIN_PASSWORD`, `E2E_AUDIT_ADMIN_TOTP`, and the corresponding `OWNER` variables. These are disposable staff accounts with enrolled MFA. Supply values privately through the test environment. Customer fixture tests may need `E2E_SECOND_EMAIL` and `E2E_SECOND_PASSWORD`. Registration tests generate their own synthetic accounts. Mail tests use the local Mailpit instance. Do not record passwords, TOTP secrets or raw traces in the handoff.

## First checks

Run these against the healthy audit app. Use one worker to keep the fixture flows predictable.

```sh
E2E_AUDIT_LOCAL=1 E2E_BASE_URL=http://127.0.0.1:8877 E2E_BROWSER_CHANNEL=chrome npx playwright test tests/e2e/guest-cart.spec.js --workers=1
E2E_AUDIT_LOCAL=1 E2E_BASE_URL=http://127.0.0.1:8877 E2E_BROWSER_CHANNEL=chrome npx playwright test tests/e2e/checkout-coupon.spec.js --workers=1
E2E_AUDIT_LOCAL=1 E2E_BASE_URL=http://127.0.0.1:8877 E2E_BROWSER_CHANNEL=chrome npx playwright test tests/e2e/storefront-ux.spec.js --workers=1
```

1. **Guest cart** — At 390px, select an available variant and check that the displayed price changes with the selection. Add, update quantity, remove, and add again. Checkout redirects to login. Register and expect direct authenticated checkout with the total near the submit button. Sign out, add the same variant, then sign in with that account. Expect one cart line with the combined quantity. The spec needs a variant with stock of at least two. The file is `tests/e2e/guest-cart.spec.js`.
2. **Checkout coupon** — Enter delivery fields, apply `LOCAL10`, and verify the subtotal, discount and final total. The delivery fields must survive each action. An invalid code must show an error and preserve the applied coupon and total. Removing the code must restore the original total. The spec uses `[name=requested_coupon_code]`, buttons `تطبيق الكود` and `إزالة الكود`, and `data-testid=checkout-submit-total`. Submitting a different code without applying it must be rejected. The PHP regression also checks ownership.
3. **Public pages** — Open home, catalog, blog, about, FAQ, contact, login, register and password reset. Expect Arabic text, `lang=ar`, `dir=rtl`, working mobile navigation, and no horizontal overflow at 390px. A missing page should show the branded 404. Check cancelled submissions and browser back navigation leave buttons usable. The spec checks missing image requests and framework error text.
4. **Customer journey** — Run the updated customer and Phase 1 specs with the required fixture variables. Check wishlist, review, cart, checkout, phone validation, order detail, tracking and cancellation. Verify the order remains unpaid and awaits approval. Check coupon application before submit and compare the final order total with checkout. The customer spec also covers password change, optional email verification and reset using Mailpit.
5. **Staff and owner** — Run `admin-platform-audit.spec.js` with disposable enrolled accounts. Verify staff MFA, owner-only route denial, and owner settings and audit access. Check product and avatar uploads and missing-image fallback on list and detail pages. Review at desktop and 390px. See the admin evidence for prior browser coverage.

## Focused PHP checks

Use an in-memory database for local PHP checks.

```sh
APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=:memory: CACHE_STORE=array SESSION_DRIVER=array MAIL_MAILER=array php artisan test tests/Feature/GuestCartTest.php tests/Feature/HandleOrdersTest.php tests/Feature/Phase1/CartAndCouponTest.php --compact
APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=:memory: CACHE_STORE=array SESSION_DRIVER=array MAIL_MAILER=array php artisan test tests/Feature/DataIntegrity --compact
./vendor/bin/pint --test
git diff --check
```

Run the relevant browser specs with the isolated environment and fixture variables described above. CI runs the full PHP suite after the push.

```sh
E2E_AUDIT_LOCAL=1 E2E_BASE_URL=http://127.0.0.1:8877 E2E_BROWSER_CHANNEL=chrome npx playwright test tests/e2e/customer-platform-audit.spec.js tests/e2e/khalo-phase1.spec.js --workers=1
```

## Original blockers and regression checks

- Guest users previously had to sign in before choosing a variant or building a cart. Check session isolation, quantity limits, unavailable variants, removal, and merge with an existing cart. A failed merge must retain the guest items for correction. Checkout remains limited to authenticated customers.
- Product prices and stock can change after adding a line. Checkout must return to the cart for review when the stored price is stale or the quantity is unavailable. A cart coupon must be revalidated, and the displayed discount and total must match submission. Applying and removing a code at checkout must preserve delivery fields. Check the invalid code and unreviewed code cases.
- Order lists previously called `links()` on an Eloquent collection. Check an empty list and a list with orders, including pagination and lifecycle labels. Verify cancellation and stock restoration with a synthetic order.
- Prior checks exposed missing `faq` and password reset views, raw `checkout.*` translation keys on an older image, stale English selectors, and an outdated empty-cart assertion. Rebuild before treating these as current failures. Check the rendered text and route responses directly.
- Product and avatar files previously produced broken storage URLs. Confirm the uploaded image loads and missing files use the branded fallback. Check EGP labels and bidirectional price display in native variant options and totals.

## Evidence and remaining checks

The focused checkout PHP run passed 22 tests and 164 assertions. The checkout coupon Chromium spec passed on the rebuilt isolated app at 390px. The earlier guest Chromium journey passed registration and existing-account merge. Luna local also reported the rebuilt guest journey passed with the selected-price and checkout total checks. Admin browser evidence is recorded in `ux-admin.md`.

The rebuilt isolated app passed all 11 tests in the phase, customer, guest cart and storefront UX specs using system Chrome. The focused empty-cart and order lifecycle PHP rerun passed 19 tests and 122 assertions. The checkout coupon spec passed separately. These checks ran against the working tree before the PR update. Admin browser results are in [ux-admin.md](ux-admin.md). Record the CI result for the pushed revision. Keep screenshots free of credentials and personal information. The checkout coupon browser check stops before submitting an order. Use the customer journey for order creation and cancellation.
