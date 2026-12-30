# Agent: 5-helpbubble-admin-and-luna — notes

## Context

Adds the `/admin` section (modeled on `htmlspace` & `webintoappv3`) and live Luna 6 (`gpt-6-luna` via OpenAI `/v1/responses`) support to `/Users/wiserbit/Code/HelpBubble`.

## Decisions

- Match `htmlspace`'s `LunaContentReviewer` protocol (`POST https://api.openai.com/v1/responses` with `gpt-6-luna`) while keeping `/chat/completions` selectable via `api_mode` for any OpenAI-compatible provider.
- Store active AI model settings in `ai_settings` (DB override -> `.env` fallback) and never leak raw `LLM_API_KEY` to the frontend.
- Keep local SQLite crawled HTMLSpace data intact by running `php artisan migrate` (not `migrate:fresh`) on the local database.

## TODO

- [x] Implement migrations, `AiSettingsService`, and dual-protocol `LlmProviderService`.
- [x] Implement `/admin/*` controllers, routes, `AdminLayout.vue`, and Vue pages.
- [x] Add `AdminSectionTest` and Responses API tests, verify build & tests.
- [x] Coordinator wires local `.env` Luna 6 key and runs live end-to-end chat test against `http://localhost:8093/`.

## Live Luna 6 Verification (2026-12-26)

- Wired local `LLM_API_KEY` (from local `htmlspace.com/.env` `CONTENT_REVIEW_OPENAI_API_KEY`, redacted), `LLM_BASE_URL=https://api.openai.com/v1`, `LLM_MODEL=gpt-6-luna`, `LLM_API_MODE=responses`.
- Verified `POST http://localhost:8098/api/widget/hb_attqimcolszkq08pxkuobh2p/chat` (`Origin: http://localhost:8093`) returned `HTTP 200` with an accurate, cross-page grounded Luna 6 answer citing `/about` and `/plans` (including exact X1/X3/X5 credit tiers and preview-only caveat).

## Verification (2026-12-26)

- `php artisan migrate --force`: ran `2026_01_01_000009_add_is_admin_to_users_table` and `2026_01_01_000010_create_ai_settings_table`; marked `demo@helpbubbleai.com` as `is_admin = true`; preserved existing SQLite data (`sites=2`, `knowledge_pages=28`).
- `npm run build`: succeeded; `public/widget.js` gzipped size = `7,857` bytes (`< 15,360` bytes).
- `php artisan test`: `103 passed (535 assertions)` in `2.08s`, including 8 tests in `AdminSectionTest` and Responses API (`gpt-6-luna`) coverage in `WidgetApiTest`.
- `node --test tests/js/widget.test.mjs`: `6 passed, 0 failed`.
