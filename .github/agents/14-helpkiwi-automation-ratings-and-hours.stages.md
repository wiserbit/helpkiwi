# Agent: 14-helpkiwi-automation-ratings-and-hours — stages

## Current stage

- [x] Stage 14A — Migration (`sites.recrawl_schedule`, `sites.next_recrawl_at`, `sites.business_hours`, `messages.rating`, `messages.rated_at`) + model updates
- [x] Stage 14B — Implement `sites:dispatch-scheduled-crawls` Artisan command, `BusinessHoursService`, `KnowledgeGapService`, and `POST /api/widget/{siteKey}/messages/{message}/rate`
- [x] Stage 14C — Add 👍 / 👎 rating buttons and online/offline Business Hours handoff copy to `resources/widget/{widget,styles}.js`
- [x] Stage 14D — Add Re-Crawl Schedule & Business Hours UI in `Author/Sites/Show.vue` / `Knowledge.vue`, Satisfaction Score & rating badges in `ConversationsInbox.vue` / `ConversationDetailModal.vue`, and Knowledge Gaps card with 1-Click Teach
- [x] Stage 14E — Unit & feature tests for scheduled crawls, ratings API, business hours evaluation, and knowledge gap clustering; run build & test suites

## Acceptance checks

- [x] `php artisan migrate` succeeds without wiping local SQLite data
- [x] `npm run build` succeeds and `public/widget.js` < 15,360 bytes gzipped (10,187 bytes)
- [x] `php artisan test` (140 passed, 1142 assertions) and `node --test tests/js/widget.test.mjs` (6 passed) pass 100%

## Next

- [x] Mission 14 complete
