# PM01 branding review — 0.1.1

Checkpoint: PM01_BRANDING_REVIEW (not approval). Replaces provisional preview only; original foundation commit and master plan preserved.

## Changes
- Original reference-inspired orange pizza-lettermark SVG and PNG, dark app icon draft.
- Orange / near-black / warm white design tokens, pill CTA, rounded inputs, outlined icons and floating navigation.
- 11 German HTML screen studies: splash, onboarding, login, registration, email verification, home, menu, product, cart, checkout, order history.
- PDF menu example: Pizza Meile #25, four prices 11/13/21.50/36.50 EUR; extra costs 1/1.50/2.50/3.50 EUR; pickup 10% from 10 EUR. Cart supports size, extras, quantity and pickup discount. Delivery quote is explicitly pending. No backend, no real authentication or order submission.

## Validation
Python token/source tests pass. Chromium browser content test (local assets embedded for test because file and localhost navigation are restricted in the container): 11 screens, no JS errors, 375px viewport no document overflow; size + extra + quantity = €48.00, pickup total €43.20, delivery quote unresolved, password visibility, menu search tested. Physical device and Windows preview pending. Food crops low resolution and illustrative; actual product photography must replace them before release. Static UI-only controls do not perform real navigation/authentication. Checkout shows pickup example only. Poppins not bundled. CTA #DB3A00 chosen for white text contrast, brighter accent #FF531A used elsewhere with dark text.

## Approval blockers
Owner approval of new mark; final photo assets; Windows environment report; final font and production platform icons; final visual review. Do not tag PM01_BRANDING_APPROVED yet.
