# PM06.1 – Local backend hotfix

- Fix JSON `is_demo` serialization in the shared order summary for create, replay, detail and listing. Monetary totals are also explicitly integers.
- Keep strict boolean assertions; extend regression coverage to replay, detail and listing.
- Provide an ASCII JSON/UTF-8 PowerShell quote test with detailed HTTP error body. Original API test already passed; the exact reason for the external 422 is not yet confirmed. If response reports invalid toppings, verify the live rules and PM_DEMO_ORDERS=true in local `.env`; do not weaken server-side validation.

After extracting at repository root: stop the running artisan server with Ctrl+C, run `php artisan config:clear` and `php artisan test` in backend, then restart `php artisan serve --host=127.0.0.1 --port=8000`. Run `scripts/Test-PM06-Quote.ps1` in another PowerShell window. Expected subtotal 2900, discount 290, total 2610 cents using original seed prices.

No migrations, dependency updates, `.env` changes, reseeding or database resets required. Tests use the existing SQLite in-memory test configuration. Do not commit local `.env` or vendor.

Verification in package authoring environment: PHP lint and isolated serializer smoke test only. Laravel integration and PowerShell HTTP execution must be checked locally.
