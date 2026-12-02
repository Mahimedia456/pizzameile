# PM06 — Local Laravel backend v0.6.0

## Install (Windows)

Extract the overlay into E:\PizzaMeile, not into a nested folder. It adds backend files and does not replace Expo configuration or application screens. The previous Phase 05.1 TypeScript hotfix is a separate patch.

From the project root run `Unblock-File .\scripts\Setup-PM06.ps1` then `powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File .\scripts\Setup-PM06.ps1`. Review the script before running. On first run Notepad opens backend/.env; enter your local MySQL password on DB_PASSWORD and save. Existing .env files are never overwritten. If it exists already, edit it manually before running. The provided configuration assumes PHP 8.4, local MySQL 8.4, database pizzameile_local, user pizzameile_app. Composer needs internet access. PHP extensions required by Composer and pdo_mysql/pdo_sqlite must be enabled. The script installs dependencies, clears config cache, generates APP_KEY only if blank, runs non-destructive migrations and seed, lists routes, and executes tests. It refuses migration unless configured for the specific local MySQL database and user. No `migrate:fresh` or DROP commands are used by setup. Tests use in-memory SQLite instead of the local MySQL database.

Start `php artisan serve --host=127.0.0.1 --port=8000` in backend. API URL: http://127.0.0.1:8000/api/v1. Check `/health` and `/menu`. `/up` is the framework health check (not a database check). Android emulator later uses 10.0.2.2; physical device needs an explicit LAN binding, firewall and development-only HTTP configuration in PM09. Do not expose this dev server to the public internet.

## API contract (JSON, Accept: application/json)

| Method | Path relative to /api/v1 | Auth / body |
|---|---|---|
| GET | /health | Public, verifies DB connectivity |
| GET | /menu | Optional category (cat-01 etc.), q (name, ingredients, exact product ID) |
| GET | /restaurant | Public, hours and rules |
| POST | /cart/quote | Public, server-side price calculation |
| POST | /auth/register | name, email, password, password_confirmation, optional phone |
| POST | /auth/login | email, password; verified account required |
| POST | /auth/verify | email, six digit code |
| POST | /auth/resend | email |
| POST | /auth/forgot | email |
| POST | /auth/reset | email, code, password, password_confirmation |
| POST | /auth/logout | Bearer token |
| GET/PATCH | /me | Bearer token; patch name, phone |
| GET/POST | /addresses | Bearer token; street, house_number, postcode, city, optional notes |
| PUT/DELETE | /addresses/{id} | Bearer token, address ownership enforced |
| POST | /orders | Bearer token, quote fields + idempotency_key (UUID), payment_method (cash) |
| GET | /orders | Bearer token; paginated |
| GET | /orders/{public_id} | Bearer token; ownership enforced |

Quote example: `{"mode":"pickup","items":[{"product_id":"25","size":1,"extras":["Extra Käse"],"quantity":2}]}`. Returns 2900 cents subtotal, 290 cents pickup discount, 2610 cents total. Size is zero-based original variant position (not array offset if admin disables variants). Pasta uses `choice` and `xxl`; side/salad use `choice`. Prices and totals submitted by clients are not accepted as authoritative. Add UUID idempotency_key and payment_method cash for order creation. Orders accepted only during restaurant hours, for verified customers, in local/testing environment with demo flag enabled; delivery quotes require manual review and cannot be submitted. Prices are integer cents. Order items store snapshots so later price changes do not rewrite history.

Mail log driver: codes are generated randomly, expire after 10 minutes, and allow up to 5 failed attempts per code. Read backend/storage/logs/laravel.log locally. Codes are hashed in DB, never returned by API. Do not ship log mailer or logs with production. Production SMTP, per-account abuse protection, legal/allergen verification, payment provider, distance validation, deposit treatment, guest order authorization, account deletion/data retention, admin CRUD/status updates and native API integration are not completed here. No real orders are delivered; payment status is unpaid. Production orders are disabled by design. Admin UI is PM07 and mobile REST integration PM09.

## Data and testing

The bundled catalog is byte-for-byte identical to PM05 catalog.v1.json. Seeder adds missing records rather than overwriting edited prices/settings. Includes 17 categories, 228 products, 492 prices, size surcharges and restaurant rules. Allergens/additives remain unknown, no inferred values. Demo topping list is provisional. Verify with `php tests/pm06/catalog-check.php` from project root. Framework tests cover catalog reseeding, quote, registration/verification, authentication, order idempotency/ownership and Christmas Eve hours. Composer is unavailable in the artifact generation runtime and network DNS failed; PHP lint and standalone seed check passed, Laravel installation and tests have NOT run here. Run the setup script on Windows for verification. Composer lockfile is intentionally generated locally; commit it after successful install. Never commit backend/.env, vendor, mail logs, keys or database dumps. No GitHub or server modifications made.
