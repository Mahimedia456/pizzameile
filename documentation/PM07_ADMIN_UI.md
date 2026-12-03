# PM07 — Restaurant Studio · v0.7.0

Requires PM06 and its v0.6.1 hotfix. Extract overlay at repository root. No new Composer or npm packages, no database schema changes, no mobile changes. Only `routes/web.php` and `routes/console.php` are replaced from the known PM06 baseline (each gains a require statement); preserve any custom local modifications before extraction. Other files are new.

## Local review

From `backend`, run `php artisan optimize:clear`, `php artisan route:list --path=admin`, `php artisan test`. Create a separate local admin using `php artisan pm:admin-create admin@pizzameile.test`. Enter your own password twice (12–72 bytes). Do not reuse database passwords. Existing accounts are never promoted or changed by this command. If the account already exists, use its existing password or a different email.

Start `php artisan serve --host=127.0.0.1 --port=8000` and visit `http://127.0.0.1:8000/admin`. The session login is real, uses existing users.role=admin, CSRF, rate limiting and session regeneration. Non-admin users are forbidden; preview routes are unavailable outside local/testing. Keep the local server bound to loopback for this review.

## Scope

German responsive Blade UI, CSS, and vanilla JS. No Filament dependency at this stage: the design can be reviewed without a new Composer install. The existing Laravel session/auth mechanisms are used. Menu browsing uses the original imported catalog JSON (228 products, 17 categories, 492 prices), NOT current database edits. Dashboard statistics, orders, customers and marketing are explicitly marked illustrative. No product/price/order edits are persisted. Staff roles beyond admin, image uploads, CRUD, live order status, refunds, exports, notifications and reports are PM08+ tasks. Local preview admin only; not production-ready. No actual customer data appears in demo tables.

## Verification

PHP lint and browser UI smoke tests are executed during package preparation. Full Laravel runtime/authorization tests are included in `backend/tests/Feature/AdminPreviewTest.php` but need execution in your Windows Composer environment. Previous PM06 tests must also pass before committing. No hosting or GitHub changes made by this ZIP.
