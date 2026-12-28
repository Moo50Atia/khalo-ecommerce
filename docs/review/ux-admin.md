# Admin image and localization verification

This record covers the admin, owner, MFA, image, and currency work completed for the PR 6 UX pass. Browser checks used the isolated local audit stack at `127.0.0.1:8877` and disposable synthetic accounts. No seeded customer or existing order was changed. Credentials and raw logs are not included here.

## Image handling

- Added the shared `<x-image-fallback :src="$path" :alt="$label" kind="product|avatar" class="..." />` Blade component. Pass the storage-relative path from the image record. The component checks `Storage::disk('public')->exists()` before outputting a storage URL, uses a branded product or avatar SVG when the file is missing, and falls back on an image load error.
- Replaced admin product, blog, dashboard, and user image markup with the shared component. Admin product and blog edit/detail screens now show the current image or the branded fallback.
- User avatars are stored through the existing polymorphic `images` relation. Admin user lists eager-load avatar records; list, edit, and detail screens display the uploaded file. User updates discard the uploaded file field before saving user attributes, then replace the related avatar image.
- Real Chromium uploaded a synthetic product image through the admin product form. The product list showed the stored image at its storage URL. The same pass loaded all 14 missing-product fallbacks on the admin list, with zero failed asset requests or page errors.
- A separate owner UI flow uploaded a synthetic avatar. It rendered on the admin user list and detail screens, with zero failed asset requests or page errors.
- The actual public SVGs were copied into the ephemeral audit app container because the stack does not bind-mount `public/`. The PR source contains the assets for normal release builds. The copy was not made to the repository or a persistent volume.
- Invalid storage paths, including encoded traversal and backslashes, also use the fallback. A focused component test covers these cases.

## Arabic and currency

- Replaced remaining English labels and controller success/error messages in the admin screens with Arabic, including user, category, coupon, product, blog, activity log, and MFA flows.
- Localized activity event labels and the initial inventory movement reason.
- Inventory now displays Arabic movement types, the variant option, the responsible user, and the recorded reason.
- Admin and lifecycle email amounts use the shared `MoneyFormatter::egp()` result inside `<bdi dir="ltr">`. The owner settings form retains `EGP` as its stored currency code.
- Scanned admin and email templates/controllers for leftover English display literals, currency variants, and debug output. No debug dumps or console logging were found.

## Browser coverage

Owner authenticated pages were opened at 390px: dashboard, products, users, categories, coupons, owner staff, owner settings, MFA setup, and activity logs. All returned 200 and fit without horizontal overflow. No asset failures or JavaScript page errors were observed.

The final read-only Chromium pass opened 17 admin and owner pages at both 1440px and 390px, including create forms, orders, inventory and blogs. All 34 visits returned 200 with Arabic RTL document settings. No broken images, unisolated EGP amounts, English control labels in the checked set, HTTP failures, console errors or page errors were detected. The authenticated admin browser suite passed both tests, including denial of owner controls to an administrator.

## Automated checks

- Admin feature tests: 43 passed, 221 assertions.
- Image fallback component tests: 4 passed, 10 assertions.
- Activity log and inventory feature tests passed after translating movement labels.
- Money formatter test: 1 passed, 3 assertions.
- Blade view compilation passed.
- Targeted Pint and `git diff --check` passed.

## Limitations

- The admin browser pass checked rendered pages and a defined set of English control labels. It does not establish translation coverage for every possible dynamic record or validation message.
- The email template was checked for Arabic status and bidi-safe EGP formatting; this UX pass did not send a new lifecycle email through Mailpit.

## Product card replacement

- The product card relationship selects the newest card by ID when legacy duplicates exist. Replacement stores the new file first, locks the product during the database change, removes prior card records, and deletes unreferenced old files after commit. Gallery and shared files remain referenced. The product image relations and dashboard cache are invalidated.
- Focused tests passed with 3 tests and 12 assertions covering lazy and eager selection, replacement with a shared gallery file, cache invalidation, and record failure cleanup.
- Chromium on the isolated audit stack uploaded and replaced a synthetic product image through the admin form. The new image loaded in admin detail, admin list and storefront detail. The old file was removed and no browser errors were observed. Three synthetic products remain from the diagnostic and final runs.
