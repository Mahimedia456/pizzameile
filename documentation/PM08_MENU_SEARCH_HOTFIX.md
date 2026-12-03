# PM08.1 — Exact menu-number search (v0.8.1)

Prerequisite: PM08 v0.8.0. Overlay into the existing project root. No database migration, reseeding, Composer update, mobile changes or credentials are required.

Root cause: q=25 matched both ID 25 and descriptions containing 250 mL. Once product 25 was disabled, four unrelated drinks remained. Active product/category filters were already present. Pure numeric queries and numeric IDs with one alphabetic suffix now match exact menu numbers; suffix case is normalized. Text queries still search name, description and ID. Search for a volume using its unit, e.g. 250 mL.

The original deactivation assertion remains; additional feature assertions verify the persisted flag, unavailable-product checkout rejection, and text search. A new API feature test covers numeric IDs, suffixes, text and nonexistent IDs. Full feature test execution is pending in the local Windows Laravel environment. PHP syntax and isolated SQLite search semantics using the exact seed catalog were checked during packaging.

After extracting: `cd backend`, `php artisan optimize:clear`, `php artisan test`. Expected 18 passing tests if the original 17 plus the new test pass. Do not reset any database.
