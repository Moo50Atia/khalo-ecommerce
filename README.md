# Khalo Commerce

**Private review copy · 22 December 2026 · Do not accept orders yet**

The first milestone should be one correctly priced order that a customer can place and the brand can fulfill. The cart and checkout templates are incomplete, customer checkout is blocked by policy, and inventory and payment handling still need work.

- [Feature comparison and launch decisions](docs/store-review.md)
- [Storefront and order management references](docs/references.md)
- [Security requirements and acceptance checks](docs/security.md)
- [Test results and performance plan](docs/testing.md)

## Provenance

Imported [Laravel-Ecommerce main at a1caf83](https://github.com/Moo50Atia/Laravel-Ecommerce/tree/a1caf83054dc99be6517e994fda74d9b34004e5b) into independent history. GitHub listed no releases when reviewed. The import omits personal account seeding, development notes and editor state. No existing database, uploads or environment secrets were imported.

[Review the single-brand changes](https://github.com/Moo50Atia/khalo-ecommerce/compare/8bd2f10...7a6e736). Vendor portals, plan administration and subscriptions are out of the storefront. The shared schema still contains marketplace relationships.

## Local review

Use PHP 8.3 with PDO SQLite, Composer, Node and npm. The lock file rejected PHP 8.5. On a fresh checkout run the following locally.

```sh
composer install
cp -n .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm ci
npm run build
php artisan serve
```

Use a new disposable database. SQLite skips full-text indexes and stored procedures. The inherited demo seeders assume marketplace data and should stay out of production. See [verification notes](docs/testing.md) before evaluating the suite.
