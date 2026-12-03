# PM10 · v0.10.0 · Local communications & payment foundation

Requires PM09 and PM08.1. Overlay at repository root. Back up local edits and database first. Stop Artisan and Expo. Do not replace .env, composer.lock, package.json, or eas.json. No new packages. `php artisan pm:admin-migrate` applies the additive order_notifications migration to the checked local database. Run `php artisan test` (testing uses SQLite memory). No reseeding or destructive migrations.

## Email
Existing SMTP environment remains unchanged. Rotate any exposed mailbox password. Use the verified provider SMTP settings in backend/.env; never commit them. OTP and password-reset emails now have German HTML branding. Local `MAIL_MAILER=log` is usable with dummy accounts; SMTP sends actual messages. `php artisan pm:mail-test YOUR_OWN_EMAIL` sends a deliberately invalid code to an explicit test recipient. It does not prove inbox delivery; check inbox/spam. `PM_ORDER_TEST_MAIL=true` optionally sends demo-order receipt and status emails to the address on the order snapshot; default false. Use only consenting test accounts. Clear config cache after editing. Mail failures after saved order do not undo the order; no automatic retry or delivery guarantee. OTP mail behavior remains synchronous.

## Notification inbox
GET /api/v1/notifications (authenticated, paginated); POST /api/v1/notifications/{id}/read (owner only). New order and admin status changes record events transactionally. No backfill for past orders. Mobile profile > Mitteilungen; refresh and mark as read. Existing order-detail polling is retained. No OS push transport or device registration implemented.

## Admin
Visible authenticated admin pages poll /admin/order-alerts every 10 seconds. Click Ton aktivieren to enable browser audio. Poll pauses when tab hidden. No guaranteed background alert, no automatic reload of forms. On orders/kitchen/history select Küchenbon to print an 80mm-style kitchen ticket using browser print settings. Not a fiscal invoice. Existing production admin and demo restrictions remain.

## Payments
GET /api/v1/payment-methods exposes cash in local demo mode only, Stripe and PayPal unavailable. Existing checkout remains verified account + pickup + opening hours only; no actual money collected. No gateway sandbox calls, webhooks, refunds, or production delivery enabled. Separate merchant onboarding, signed webhook reconciliation and native push credentials remain release blockers. No change to Expo SDK/EAS settings.

## Validation
PHP lint and JS syntax checked in authoring environment; Laravel runtime tests and native typecheck/device tests must run locally. No server deployment or remote Git writes. Do not commit .env, logs, tokens, vendor, node_modules, or real customer data.
