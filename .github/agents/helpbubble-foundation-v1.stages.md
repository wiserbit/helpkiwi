# Agent: helpbubble-foundation-v1 — stages

## Current stage

- [x] Stage 1A — Scaffold Laravel 12 + Inertia Vue 3 + Tailwind + Breeze + Sanctum + Ziggy + Heroicons in `/Users/wiserbit/Code/HelpBubble`
- [x] Stage 1B — Create migrations, Eloquent models, relationships, factories, and `config/helpbubble.php`
- [x] Stage 2A — Implement PlanQuotaService, Site CRUD (`/author/sites`), `hb_` key generation, and `allowed_domains` validation
- [x] Stage 2B — Write & pass feature tests for auth, plan site-count limits, Site CRUD, and domain whitelist normalization

## Acceptance checks

- [x] `php artisan migrate:fresh` runs cleanly on SQLite
- [x] `php artisan test` passes all auth + Site CRUD + plan limit tests (37 passed, 147 assertions)
- [x] `npm run build` compiles Vite assets without errors

## Next

- [x] Mission 1 complete — ready for Missions 2, 3, and 4
