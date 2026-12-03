# PM08 · Local database-backed administration · v0.8.0

Prerequisites: PM06 + v0.6.1 hotfix + PM07 installed; PHP 8.4, Composer dependencies installed, MySQL pizzameile_local running. Stop the Artisan server, back up the local database and any local code changes, extract the overlay into the project root. Run `php artisan optimize:clear`, `php artisan pm:admin-migrate`, `php artisan test` from backend. Start `php artisan serve --host=127.0.0.1 --port=8000`. Use existing admin credentials or `php artisan pm:admin-create admin@pizzameile.test` for a new account only.

## Implemented
- Live database dashboard, orders by Berlin calendar date, real paid non-demo revenue separated from test orders, seven-day order chart.
- Active order list, kitchen cards, terminal order history, item snapshots, validated status transitions for demo orders only. Refresh manually.
- Search, paging, category filter, create/edit product, price variants in integer cents, deactivate (no hard deletes), upload validated JPEG/PNG/WebP up to 4 MB, private storage served through a raster-only endpoint. Image URLs are API-relative; Phase 09 must resolve them against backend origin. Old uploaded files are retained.
- Categories create/edit/deactivate, preserving product types and history; settings edit weekly hours, contact data, pickup discount and pasta surcharge. Delivery and annual closures remain unchanged. Customers/admins read-only, audit entries for mutations, CSRF and existing local-only admin middleware.
- One additive migration: admin_activity. No existing tables dropped, seed data not overwritten, mobile and Composer files unchanged. Existing product/category IDs stable. Admin UI uses custom Blade instead of Filament.

## Test acceptance
Run all Laravel tests (SQLite in memory configured in phpunit.xml). Check login, add a test product, edit price, query menu and cart quote, hide product, upload image, process a test order. Restore any test edits in your local MySQL manually; tests themselves use isolated SQLite. Do not use migrate:fresh. Verify `.env`, storage logs, private product images and vendor excluded from Git. Uploaded images are runtime data: backup separately.

## Still pending
Actual Composer/Laravel runtime and browser QA must run on Windows. No real payments, no production orders, no delivery geocoding, no role mutation, no customer deletion, no coupons/push campaigns, no verified allergens. Kitchen board refresh is manual. Production admin remains disabled by existing middleware. Phase 09 integrates mobile API, including relative image URLs and status mapping. Phase 12 hosting deployment deferred.
