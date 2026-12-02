# PM05 • Complete menu & business rules • v0.5.0

## Installation
Overlay paths relative to `E:\PizzaMeile`, after PM04. Back up manual changes first. Does not contain `.git`, package.json, package-lock.json, EAS settings, or authentication files. No new dependencies. Run mobile `npm run typecheck`, then from project root `node tests/pm04/catalog.test.cjs` and `node tests/pm05/menu.test.cjs`. Native QA still required. Do not publish private company assets without approval.

## Source of truth
Original PDF `Version 4 Pizza_Meile_Karte_Preise_angepasst.pdf`, valid 01.11.2026, 10 pages. The canonical UTF-8 JSON is `data/menu-json/catalog.v1.json`; source page and original item number retained. Integer EUR cents. 228 unique product numbers (including 79a/79b), 17 categories, 88 four-size products and 140 single-price products; 492 base/variant price values. Price ledger in `tests/pm05/source-prices.tsv` extracted separately from the PDF text. Wrapped names/descriptions joined; source spelling and trailing punctuation retained. Short category labels are UI aliases; original headings stored separately. Blank descriptions are blank, not invented recipes.

Mobile offline data is generated with `node scripts/Generate-Menu.cjs`; `--check` verifies exact consistency. The generated TypeScript file stays inside mobile for Metro compatibility. For PM06 import use JSON, not generated TypeScript. Existing IDs and prices remain stable. Category IDs are proposed seed keys. No database migrations or live API yet.

## Rules and assumptions
- Page 1: Mon–Sat 16:30–22:00, Sun 11:00–22:00, 24 December closed. Berlin timezone, informational status based on device time; annual Christmas Eve closure interpreted from source. Other holiday overrides need admin. Demo checkout intentionally allows closed-hours tests.
- Page 1: Ahlbach free delivery. Outside Ahlbach free from €18 up to 5 km; other places on request, minimum depends on distance. Demo zone manually chosen; outside below €18 requires clarification, not an invented fee. Actual address/distance/eligibility must be server verified, minimum inside Ahlbach not specified.
- Page 1: 10% pickup discount from €10. Demo applies to subtotal including drinks; confirm deposit treatment, eligibility and rounding policy before live operation. Integer cents, nearest-cent rounding, no double tax.
- Page 2: four size prices and extra ingredient charges 100/150/250/350 cents. Demo topping list retained from PM04; source does not enumerate eligible extras, confirm for all size-based categories.
- Page 5: American pizza mozzarella-filled rim; Calzone single price. Page 6: four pasta types, +500 cents XXL only Nudelgerichte. Page 9: schnitzel sides and salad dressings. Page 10: drink prices include Pfand; breakdown not specified.
- No inferred allergens or additives: JSON null means unknown, not allergen-free. Review original menu oddities (e.g. item 173 Palakpaneer lists chicken, trailing commas and apparent typos). Verify official food images, approved ingredients, allergen and deposit data, tax details, business registration and legal checkout before launch.

## Mobile changes
Full menu searchable by name, item number, description and category. 24 initial results with load more to avoid rendering all 228 at once; recommended pizzas retained; category notes, descriptions for duplicate names, item numbers on cart and order details. Existing design tokens, photos and checkout demo remain. Only three existing illustrative product photos, other items use explicit placeholders. Orders/history still in-session only; no real payments, emails, or orders sent. Opening hours are informational (recomputed on render, not a timer). Live pricing/delivery/hours must be enforced in Laravel.

## Acceptance
Automated catalog compilation, source-price ledger comparisons, unique IDs, all price variants, modifiers, pickup thresholds, delivery boundaries and Berlin opening hours tests. PM04 regression count updated from sample to full catalog. Native dependency typecheck, Android/iOS device checks, Expo Doctor and restaurant sign-off pending. Do not mark Phase 05 approved until local checks and source review complete.
