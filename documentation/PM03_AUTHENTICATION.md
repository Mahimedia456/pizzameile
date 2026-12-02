# PM03 — Authentication UI v0.3.0 (review)
Prerequisite: PM02 Expo SDK 58 overlay installed. Extract to E:\PizzaMeile, not to mobile. No dependency, app.json, eas.json, lockfile, or Git changes are included; this deliberately preserves any existing EAS project ID and signing configuration. Uses PM02 logo and theme.

Routes: /welcome, /login, /register, /verify-email, /forgot-password, /reset-password, /profile. German UI with centered logo, rounded fields and orange pill CTA. The existing onboarding routes and splash are unchanged.

## Demo boundary
All data is ephemeral React state, lost on restart. Use fictional details. Any syntactically valid email and password of at least eight characters is accepted by demo login. Registration requires matching passwords and acknowledgement of demo mode. Fixed test code 123456, ten-minute validity and 30-second resend interval are UI simulations, not security controls. No mail, real credentials, token storage, OAuth, or real account deletion. Reset simulates success without changing real credentials. Guest mode leads to a review screen pending Phase 04. Profile address strings are test data, not verified delivery addresses. Do not ship this adapter as production authentication. Phase 06/09 replaces it with Laravel authentication, secure tokens, server validation and real email verification; phase 10 configures SMTP. No Google/Apple/Facebook buttons until working integrations are approved.

## Acceptance checks (physical device pending)
1. Cold launch and onboarding; welcome login/register/guest routes.
2. Empty/invalid email, short passwords, mismatch, demo checkbox.
3. Register test@example.de; verify wrong code then 123456; observe profile.
4. Resend disabled for 30 seconds; expires after ten minutes.
5. Forgot/reset code flow; reset returns to login.
6. Password visibility, keyboard, safe area, back navigation.
7. Profile edit, add/remove test address, save, logout, guest, demo delete.
8. Restart: session clears; onboarding remains as before.
9. npm run typecheck, npx expo-doctor, Android/iOS and standalone build checks.

## Git
Review changes, commit phase files, push to approved private/company-authorized repository. Do not mark approved until device and design checks pass.
