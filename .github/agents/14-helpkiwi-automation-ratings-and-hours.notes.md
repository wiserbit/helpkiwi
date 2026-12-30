# Agent: 14-helpkiwi-automation-ratings-and-hours — notes

## Context

Phase B upgrades for HelpKiwi: Automatic Scheduled Re-Crawling, 👍/👎 Conversation Ratings, Knowledge Gap Analytics (clustered unanswered & thumbs-down questions with 1-Click Teach), and Business Hours smart handoff.

## Decisions

- Keep 👍/👎 rating UI lightweight (~200 bytes in `widget.js`) so `public/widget.js` stays comfortably under the 15 KB gzipped budget.
- Evaluate Business Hours server-side via PHP `DateTimeZone` in `BusinessHoursService` and expose `{ enabled, is_online, status_message }` in `/api/widget/{siteKey}/config` so `widget.js` needs zero timezone-database code.

## TODO

- [x] Executed Stages 14A–14E:
  - Added migration `2026_01_01_000016_add_automation_ratings_and_hours_columns.php` and ran `php artisan migrate` non-destructively against local SQLite.
  - Added `DispatchScheduledCrawls` (`sites:dispatch-scheduled-crawls`, hourly in `routes/console.php`), `PATCH /author/sites/{site}/schedule` (plan-gated via `PlanQuotaService` + `ActivityLogService`), and schedule card in `Author/Sites/Knowledge.vue`.
  - Added `POST /api/widget/{siteKey}/messages/{message}/rate` (`throttle:widget-rate`, Origin whitelist), SVG 👍/👎 buttons in `resources/widget/{widget,styles}.js` (zero `innerHTML`, 10,187 bytes gzipped), and satisfaction KPI + rating badges across `Dashboard.vue`, `ConversationsInbox.vue`, and `ConversationDetailModal.vue`.
  - Added `BusinessHoursService` (timezone + weekly + overnight schedule evaluation), exposed `business_hours` in `GET /api/widget/{siteKey}/config`, live status banner in `widget.js` handoff form, and `PATCH /author/sites/{site}/business-hours` + card in `Author/Sites/Show.vue`.
  - Added `KnowledgeGapService` clustering repeated unanswered & thumbs-down visitor questions and surfaced Top Knowledge Gaps + 1-Click Teach modal on `Author/Sites/Knowledge.vue`.
  - Verified with `npm run build`, `php artisan test` (140 passed, 1142 assertions), and `node --test tests/js/widget.test.mjs` (6 passed).
