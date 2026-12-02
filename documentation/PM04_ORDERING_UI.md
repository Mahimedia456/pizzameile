# PM04 — Premium mobile ordering UI (v0.4.0 review)

Prerequisites: PM01–PM03 overlays applied; SDK 58 dependencies aligned on the developer's Windows machine. This overlay deliberately excludes package.json, package-lock.json, app.json, eas.json and native projects so existing dependency corrections and EAS credentials/configuration remain untouched.

## Scope
German-language home with promotional pickup banner, search and category chips; two-column product catalog; favorites; four-size pizza detail with extras and quantity; pasta type/XXL, Schnitzel sides and salad dressings; cart, pickup/delivery selection, demo checkout, confirmation, order history, status simulation and reorder. Successful demo login, verification and guest entry route to `/shop`. Account opens via navigation; returning keeps the shop session.

The 21 fixtures cover the 17 PDF category types; menu source is the uploaded Version 4 menu valid 01.11.2026. Full menu transcription and reconciliation are Phase 05. Photos are previous review assets, not verified restaurant photographs. Other products explicitly say Foto folgt. Extra ingredient names are proposed demonstration choices, not confirmed stock. System fonts still used. No invented ratings or nutrition claims. Delivery rules are simulated; geographic distance, availability, actual hours, tax, legal/allergen disclosures and payment are not validated for live operations. Pickup discount is a provisional integer-cent calculation based on cart subtotal. Cash is a demo label only. No requests to real services. Cart, favorites, orders and addresses are session-only; app restart/logout may discard them. Do not enter real personal information. No production deployment approval.

## Install & checks (PowerShell)
Back up or commit local changes before applying overlay. Extract from Downloads to E:\PizzaMeile. Keep the .git directory. Run `npm run typecheck`, `npx expo-doctor`, and `node ..\tests\pm04\catalog.test.cjs` from mobile. Run `npx expo start --clear` and test on a compatible Expo Go or existing development client. The overlay does not install new dependencies.

## Manual acceptance
1. Start app; onboarding then welcome. Guest and demo login/verification enter home; profile back returns to shop; logout removes access.
2. Search Pizza Meile and product number 25; category filter and favorites work; empty states visible.
3. Pizza Meile sizes €11/13/21.50/36.50. Large with extra cheese is €14.50; two units €29.00. Pickup total €26.10; delivery €29.00 in Ahlbach demo. Change quantities and remove items.
4. Napoli with Gnocchi and XXL: €15.00. Select Schnitzel side and salad dressing; options appear in cart.
5. Delivery sample zone outside Ahlbach below €18 blocked; at €18 allowed; further locations blocked. Missing test address blocked.
6. Submit test order, verify confirmation and history, advance simulated status, reopen order and reorder. Test Android back, iOS navigation, safe area, scroll and keyboard.
7. Check physical Android and iOS layouts, large text and touch targets. Run existing EAS preview/production builds only after checks pass.

## Verification performed
Five changed TS/TSX source files transpiled with no syntax diagnostics; pure catalog module compiled with strict TypeScript and 25 assertions passed. Native UI rendering, full dependency typecheck, EAS builds, and device tests remain unverified in this environment. PM04 is source review, not approved release.
