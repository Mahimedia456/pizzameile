# PM01 status — v0.1.0

Checkpoint: `PM01_PROJECT_FOUNDATION` (repository prepared; not branding approval).

| Work package | Status | Evidence |
|---|---|---|
| PM-01.01 | Prepared | Root, README, Git ignore, local Git baseline |
| PM-01.02 | Partial | Build container environment observed: Git 2.47.3, Node 22.16.0, npm 10.9.2, Java 21, PHP 8.4.24. Composer, MySQL client and adb not found on PATH. Windows script supplied but not executed on user's PC. Hosting not verified. |
| PM-01.03 | Blocked | Original logo not verified; no production icons or splash assets |
| PM-01.04 | Draft | JSON/CSS design tokens. White on #F6531C contrast 3.40:1; charcoal on #F6531C 5.37:1; white on action #C33A0D 5.34:1. |
| PM-01.05 | Draft | System sans, type/spacing/radius/motion tokens and browser component review |
| PM-01.06 | Pending | No approved restaurant photography yet |
| PM-01.07 | Partial | Four reference images archived; six structural layout studies; registration, full menu and final checkout designs still pending |
| PM-01.08 | Partial | Local Git baseline prepared; branding approval not achieved |

## Acceptance gate
- Confirm Windows environment and hosting capabilities.
- Obtain owner-approved logo master and photo assets; create platform icons and splash artwork.
- Finalize palette, typography and all screen previews; record visual approval.
- Tag `PM01_BRANDING_APPROVED` only after the above. Do not start production mobile UI before that gate.

## Explicit decisions
- Preserve original orange accent with a darker action color for accessible white CTA text; palette provisional.
- No third-party reference artwork used as production imagery; no generated logo presented as official.
- Git is local; no remote or deployment without credentials/authorization.
- Root is packaged for Windows extraction, not installed on the user's machine.
