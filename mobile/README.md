# PM02 • Mobile foundation review (0.2.0)
Expo SDK 58 / RN 0.88 / Expo Router. German native splash, three onboarding pages with persistent completion, welcome, safe-area layout, provisional logo/photos and shared tokens. No login, ordering or backend yet. Review build only.

Windows (Node 22.13+ or supported newer LTS):
```
npm install
npx expo install --fix
npx expo-doctor
npm run typecheck
```
Commit package-lock.json after successful resolution. Start `npm run go` only with SDK 58-compatible Expo Go, or build a dev client and run `npm start`. Android local: `npm run android` with JDK/Android SDK installed. iOS local builds require macOS.

EAS (run from mobile): `npx eas-cli@latest login`, `npx eas-cli@latest init` (select your own account/project), then `npx eas-cli@latest build --platform android --profile preview` (standalone APK). `--profile development` creates a dev client requiring Metro; `--profile production` creates store AAB (Android) or signed iOS build. iOS internal distribution: `npx eas-cli@latest build --platform ios --profile preview` requires registered devices and Apple signing; production/TestFlight: production profile, Apple Developer account, then EAS Submit. Do not commit credentials. No EAS project ID assigned in this package.

Verify native splash in release/preview, first launch slides, skip/back/next, restart persists, welcome replay, small screen and screen-reader behavior. Food crops and mark provisional; system font fallback; no production release until owner approval and native QA. Registry inaccessible in authoring environment; dependencies and native builds not executed there.
