# Agent: helpbubble-mvp-v1 — notes

## Context

Greenfield build of **HelpBubble AI** (`helpbubbleai.com`) in `/Users/wiserbit/Code/HelpBubble` based on `PLAN.md`.
Toolchain verified on macOS: PHP 8.5.13 (`/opt/homebrew/bin/php`), Composer 2.11.4, Node v26.8.1, npm 11.19.0.

## Decisions

- **Monolithic Laravel 12 + Inertia Vue 3 + Tailwind CSS** directly at `/Users/wiserbit/Code/HelpBubble` to match `PLAN.md` and sibling repos (`qrela.com`, `htmlspace.com`).
- **Blade public site + Inertia `/author/*` dashboard** to preserve SEO on marketing/docs/legal pages while delivering a reactive Vue 3 Owner Dashboard.
- **SQLite default** for zero-config local testing and first-run verification; `.env`-configured OpenAI-compatible LLM provider with deterministic fake/fallback in tests.
- **Parallel subagent split:** `helpbubble-ai-engine-v1` (backend crawler + LLM proxy + mail) and `helpbubble-widget-v1` (standalone Shadow DOM `widget.js`) run concurrently after `helpbubble-foundation-v1` locks the schema and API contracts.
- **Unanswered vs. off-topic tagging (2026-12-26):** Intentionally keep off-topic/jailbreak refusals tagged `[UNANSWERED]` during initial rollout so owners get early signal on how visitors probe the bot. Future enhancement option: add a separate `[OFF_TOPIC]` tag to refuse off-topic prompts without adding noise to the Unanswered Questions inbox.

## Verification Evidence (2026-12-25)

- `php artisan migrate:fresh --seed`: PASS (11 migrations + realistic demo seed)
- `php artisan test`: PASS — **94 passed (473 assertions)** in 1.92s
- `node --test tests/js/widget.test.mjs`: PASS — **6/6 passed**
- `npm run build`: PASS (Laravel Vite bundle + standalone `public/widget.js`)
- `public/widget.js` size: **27,949 bytes raw** / **7,857 bytes gzipped** (under 15,360 byte budget)
- Live HTTP smoke test (`php artisan serve --host=127.0.0.1 --port=18089`):
  - `200 OK` on `/`, `/pricing`, `/docs`, `/help`, `/terms`, `/privacy`, `/contact`, `/sitemap.xml`, `/robots.txt`, `/widget.js`, `/login`, `/register`
  - `GET /api/widget/{siteKey}/config`: `200 OK` with whitelisted Origin, `403` with unauthorized Origin
  - `POST /api/widget/{siteKey}/chat`: `200 OK` with grounded reply JSON

## TODO

- [x] Move `composer.phar` to `/tmp/composer.phar` and clean up after verification.
- [x] Complete Mission 1 (`helpbubble-foundation-v1`).
- [x] Complete Missions 2 & 3 in parallel.
- [x] Complete Mission 4 (`helpbubble-web-ui-v1`).
- [x] Run full verification and first-run live smoke test.
