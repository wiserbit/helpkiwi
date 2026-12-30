# Agent: helpbubble-mvp-v1 — stages

## Current stage

- [x] Phase A — Create all 5 four-file mission packages in `.github/agents/`
- [x] Phase B — Execute Mission 1: `helpbubble-foundation-v1` (Scaffold, Schema, Auth, Plans & Sites CRUD)
- [x] Phase C — Execute Mission 2 (`helpbubble-ai-engine-v1`) & Mission 3 (`helpbubble-widget-v1`) in parallel
- [x] Phase D — Execute Mission 4: `helpbubble-web-ui-v1` (Public Blade Site, 10s Live Demo, Inertia `/author/*` Dashboard, Billing Stubs)
- [x] Phase E — End-to-end verification (`php artisan test`, `npm run build`, widget gzip size check, live local smoke test)

## Acceptance checks

- [x] `php artisan test` passes 100% with zero failures (94 passed, 473 assertions)
- [x] `npm run build` succeeds cleanly (Inertia app + public-site + standalone `public/widget.js`)
- [x] `gzip -c public/widget.js | wc -c` is `< 15360` bytes (7,857 bytes gzipped)
- [x] Local server (`php artisan serve`) responds `200 OK` on `/`, `/pricing`, `/docs`, `/help`, `/terms`, `/privacy`, `/contact`, `/widget.js`
- [x] Authenticated `/author/dashboard` renders and demo seeder populates a ready-to-test site

## Next

- [x] Ready for user's first local test (`php artisan serve`, login as `demo@helpbubbleai.com` / `password`)
