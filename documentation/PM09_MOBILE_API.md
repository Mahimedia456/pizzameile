# PM09 – Mobile and Laravel API integration (v0.9.0)

Prerequisites: PM01–PM08 and PM08.1, local MySQL running, existing Laravel dependencies installed. This is a local test build, not a production ordering system. The overlay leaves mobile package.json, lockfiles, app.json, eas.json, backend .env, data and migrations untouched.

## Install

1. Extract the overlay into E:\PizzaMeile after backing up local changes. Run `php artisan optimize:clear` and `php artisan test` in backend. The suite should have 19 feature tests after PM08.1 + PM09.
2. In mobile run `npx expo install expo-secure-store expo-crypto`, then `npm run typecheck` and `npx expo-doctor@latest`. Native development clients must be rebuilt to include the new native modules (Expo Go may be used if both modules and the correct SDK are included).
3. Start backend: `php artisan serve --host=127.0.0.1 --port=8000` for Android emulator, then run `npx expo start --clear` from mobile. Default development URL is http://10.0.2.2:8000/api/v1 on Android; on iOS simulator it is http://127.0.0.1:8000/api/v1 when backend is on the same host. No release build may use a non-HTTPS URL.
4. For a physical phone, use a trusted private network with disposable test accounts only. Start Laravel on `--host=0.0.0.0 --port=8000`, allow the port only for the private network in Windows Firewall, find the PC's LAN IPv4 using `ipconfig`, and set `EXPO_PUBLIC_API_URL=http://YOUR_PC_IPV4:8000/api/v1` in mobile/.env.local. Restart Metro. Do not forward this port from the internet. Device/OS cleartext policy may require a local native debug build; do not disable transport security globally in release builds.
5. API health: http://127.0.0.1:8000/api/v1/health. Use the local log mailer (`MAIL_MAILER=log`); registration and reset code appears in backend/storage/logs/laravel.log. Never share this log. `PM_DEMO_ORDERS=true` is local-only. Checkout requires verified account, pickup, open restaurant. Delivery stays blocked for manual review. Do not modify production opening hours to run tests.

## Checks
- Register test account, read code from local log, verify, log in with password, restart app and verify token restoration. Invalid login and code must fail. Reset password and log in again. Logout removes local token; if network fails, server-side token revocation is not guaranteed until expiry.
- Guest can browse but cannot place orders. Account supports live profile and address CRUD. Account deletion, guest checkout, real mail, real payment and delivery still pending. Favorites and cart are session-local. Switching guest to account resets cart.
- Edit a test product in admin, refresh menu, check price/availability and uploaded image; restore original. Missing product photos show logo placeholders. Banner uses earlier illustrative art.
- Quote for 2 Pizza Meile No.25, size position 1, Extra Käse: 2900 subtotal / 290 discount / 2610 total cents with original settings. Server quote is authoritative. Checkout validates acknowledged total; concurrent price changes return 409, then refresh and confirm again.
- Place pickup test order during Berlin opening hours. Verify same order in admin and mobile history, update order status via admin, refresh or wait for 15-second detail polling. Reorder revalidates product/variant and options against loaded catalog; server recalculates. Retry of unchanged order in same mounted shop uses same idempotency key. Across app restarts, check history before trying again; persistent pending-order recovery is not implemented.
- Run `node tests/pm09/live.test.cjs` and `node --experimental-strip-types tests/pm03/validation.test.cjs` from root. Existing PM04/05 tests are still valid for the archived fixture catalog, not the live menu.

## Deployment boundary
No production hosting changes. Use HTTPS and explicitly configure EXPO_PUBLIC_API_URL for EAS release builds, plus production backend configuration in later phases. Local demo-only backend protections remain enabled. Expo 58 dependency versions are preserved; Expo install selects matching SecureStore and Crypto versions. Test real devices before approving.
