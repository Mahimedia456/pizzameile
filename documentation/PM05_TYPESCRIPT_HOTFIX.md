# PM05.1 — TypeScript compiler compatibility

Fixes TS5112 in standalone catalog tests. Both tests invoke the installed compiler with explicit file arguments. TypeScript 6+ receives `--ignoreConfig`; the tests use an isolated temporary working directory and Node16 module resolution. The main app typecheck continues to use its own tsconfig. No app source, menu data, dependency, Expo or EAS configuration changes.

Local verification: both test suites passed with TypeScript 5.8.3; TypeScript 6 execution remains to be confirmed on the target Windows machine.

Run from `mobile`: `npm run typecheck`, `node ..\tests\pm05\menu.test.cjs`, `node ..\tests\pm04\catalog.test.cjs`. Stop and inspect errors before committing.
