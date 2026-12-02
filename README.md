# Pizza Meile — PM01 foundation
Branding review update: `PM01_BRANDING_REVIEW` (v0.1.1). See `documentation/PM01_BRANDING_REVIEW.md` and open the revised local preview.

Status: **PM01_PROJECT_FOUNDATION** (prepared in Linux; Windows environment and branding approval pending).

## Windows setup
1. Extract `PizzaMeile_Phase01_v0.1.0.zip` to `E:\` so the root is `E:\PizzaMeile` (or any folder of your choice).
2. Open PowerShell in the extracted folder.
3. Run `git status` and `git log -1 --oneline` (Git must already be installed).
4. Run `powershell -NoProfile -File .\scripts\Check-Environment.ps1`. It only reads tool versions and writes `scripts/environment-report.json`; it does not install software. If local policy blocks the file, review it first and run `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\Check-Environment.ps1` for that process only.
5. Open `branding/design-system/preview.html` in a browser. This is a local design review, **not the mobile application**.

## Scope
React Native + Expo + TypeScript; Laravel REST API + MySQL; Filament admin; German de-DE, EUR, Europe/Berlin. Native identifiers proposed: `com.pizzameile.app`. No framework installed yet: Phase 02 and Phase 06 own initialization respectively. No credentials, external services or remote GitHub repository configured.

## Sources
`documentation/master-v1.0.pdf` is the approved planning baseline; `data/source-menu/menu-2026-11-01.pdf` is the initial menu authority. The four screenshots in `branding/references` are internal visual references, not production assets. Do not copy their logos, food images or artwork into the app.

See `documentation/PM01_STATUS.md` for pending approvals and `branding/design-system/tokens.json` for the provisional palette. Finalize the actual restaurant logo and screen previews before Phase 02.
