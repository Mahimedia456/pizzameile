# Pizza Meile • Development tracker
Baseline: SDK 58, React Native 0.88, Expo Router, TypeScript; Laravel/MySQL/Filament. German UI. ZIP overlays relative to E:\PizzaMeile; no .git bundled. Commit reviewed files and push after each phase, preserve existing history. No credentials or private assets on public GitHub without approval.

| Phase | Scope | Status / acceptance gate |
|---|---|---|
| 01 | Root, branding and design system | Revised preview packaged; owner approval and asset verification pending |
| 02 | Mobile foundation, splash, walkthrough, welcome | Source review package; npm, native devices and APK test pending |
| 03 | Login, registration, email verification, reset, profile | Source review overlay; demo flow only, native tests pending |
| 04 | Home, menu, details, cart, checkout, order history | Source review overlay; 21 fixtures, 25 catalog assertions passed; native checks pending |
| 05 | PDF menu and business rules | Source review overlay; 228 products, 492 price entries; native QA and restaurant approvals pending |
| 06 | Laravel/MySQL/API | Pending; migrations, tests and versioned API |
| 07 | Admin UI | Pending; menu, staff and orders workflows |
| 08 | Admin/backend integration | Pending; live CRUD, pricing, order state and permissions |
| 09 | Mobile/backend integration | Pending; auth, live catalog, checkout, history |
| 10 | Payments, emails and push | Pending; provider sandbox, verification and failure handling |
| 11 | QA | Pending; Android/iOS device, security, regression and business rules |
| 12 | Deployment and handover | Pending; production hosting, APK/AAB/iOS, legal and operational readiness |

Phase 02 prepared in parallel to save time, not a branding approval. Do not tag approved before testing. Build preview standalone APK and iOS through EAS. Later phase overlays are provided when implemented, not empty ZIP placeholders.
