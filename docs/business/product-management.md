# Product Management — Khalo E-commerce

## Catalog Model

Khalo sells physical products with variants under a single brand in Egypt (EGP, Arabic-first).

### Product Capabilities

- Create, edit, publish, unpublish, and archive products.
- Arabic product names, descriptions, and specifications.
- Hierarchical categories and subcategories.
- Primary and ordered gallery images.
- Featured products, regular prices, and discounted prices (stored in integer piastres).
- Archiving a product hides it from active purchasing while preserving all historical order records (TC-16).

### Product Variants

Each sellable variant has:
- Unique `sku` (e.g., `KH-BLK-S`, `KH-BLK-M`, `KH-WHT-M`).
- Option combination (e.g., Color + Size).
- Price or price adjustment (integer piastres).
- Variant-level stock quantity and availability status.
- Optional variant-specific image.

Products without visible customer options automatically receive a single default variant so inventory, cart, and order pipelines operate uniformly on variants.

### Customer Storefront Discovery

- Category navigation, search, price/availability filters, sorting, and pagination.
- Variant selector displaying real-time price and stock availability per combination.
- Related products, authenticated wishlist, and moderated product reviews.
