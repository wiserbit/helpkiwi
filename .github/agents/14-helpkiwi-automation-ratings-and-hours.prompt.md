# Agent: 14-helpkiwi-automation-ratings-and-hours — prompt

## Context

Target repo: `/Users/wiserbit/Code/HelpKiwi` (after Missions 12 & 13).
PHP 8.5.13 & Node v26.8.1 are at `/opt/homebrew/bin`. Always prefix bash commands with `export PATH="/opt/homebrew/bin:/usr/local/bin:$PATH"` if needed.
Read `.github/agents/14-helpkiwi-automation-ratings-and-hours.instructions.md` first.

## Goal

Implement Automatic Scheduled Re-Crawling, 👍/👎 Conversation Ratings, Knowledge Gap Analytics with 1-Click Teach, and Business Hours Smart Handoff across backend, `widget.js`, and the Vue dashboard.

## Scope

1. **Migration & Models:**
   - Add `recrawl_schedule` (`manual`|`daily`|`weekly`|`monthly`, default `'manual'`), `next_recrawl_at` (nullable timestamp), `business_hours` (nullable json) to `sites`, and `rating` (nullable tinyInt) & `rated_at` (nullable timestamp) to `messages`.
2. **Scheduled Re-Crawling:**
   - Create `App\Console\Commands\DispatchScheduledCrawls` (`sites:dispatch-scheduled-crawls`), register hourly in `routes/console.php`, and add `PATCH /author/sites/{site}/schedule` (plan-gated via `PlanQuotaService` + `ActivityLogService`).
3. **Conversation Ratings:**
   - Add `POST /api/widget/{siteKey}/messages/{message}/rate` (`WidgetApiController@rateMessage`) with Origin whitelist & rate limit.
   - Add subtle 👍 / 👎 buttons on assistant messages in `resources/widget/{widget,styles}.js` (with active state feedback).
   - Display rating badges & satisfaction KPI in `ConversationsInbox.vue`, `ConversationDetailModal.vue`, and `Dashboard.vue`.
4. **Business Hours & Smart Handoff:**
   - Create `App\Services\BusinessHoursService` evaluating timezone + weekly schedule, returning `{ enabled, is_online, status_message }` in `GET /api/widget/{siteKey}/config`.
   - Show live online/offline status message inside `widget.js` handoff view.
   - Add `PATCH /author/sites/{site}/business-hours` and a clean **Business Hours & Handoff** card in `Author/Sites/Show.vue` (using `ComboSelect` + `[?]` `HelpPopover` tooltips).
5. **Knowledge Gap Analytics:**
   - Create `App\Services\KnowledgeGapService` clustering repeated unanswered & thumbs-down questions per site.
   - Surface a **Top Knowledge Gaps** panel on `Author/Sites/Knowledge.vue` (and/or `Author/Sites/Conversations.vue`) with occurrence count and a direct **1-Click Teach** modal/button.
6. **Tests & Verification:**
   - Add unit & feature tests for `BusinessHoursService`, `KnowledgeGapService`, `sites:dispatch-scheduled-crawls`, `rateMessage` endpoint, and schedule/business-hours updates.
   - Run `php artisan migrate`, `npm run build`, `php artisan test`, and `node --test tests/js/widget.test.mjs`; update `14-helpkiwi-automation-ratings-and-hours.{stages,notes}.md`.

## Acceptance checks

1. `php artisan migrate` succeeds without wiping local SQLite data.
2. `npm run build` succeeds and `public/widget.js` < 15,360 bytes gzipped.
3. `php artisan test` and `node --test tests/js/widget.test.mjs` pass 100%.
