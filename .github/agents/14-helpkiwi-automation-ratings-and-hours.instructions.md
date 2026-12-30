# Agent: 14-helpkiwi-automation-ratings-and-hours

## Mission

Implement Phase B automation, feedback, and owner insight features in `/Users/wiserbit/Code/HelpKiwi`:
1. **Automatic Scheduled Re-Crawling** (`manual` | `daily` | `weekly` | `monthly`) + Artisan scheduler command `sites:dispatch-scheduled-crawls`.
2. **Conversation Ratings (👍 / 👎)** in Shadow DOM `widget.js` + `POST /api/widget/{siteKey}/messages/{message}/rate` + satisfaction KPI & inbox indicators.
3. **Knowledge Gap Analytics** (clustered repeated unanswered & thumbs-down visitor questions with direct **1-Click Teach**).
4. **Business Hours & Smart Handoff** (per-site timezone + weekly hours + live online/offline status & tailored handoff messaging in `widget.js`).

## Boundaries

- Only modify files inside `/Users/wiserbit/Code/HelpKiwi`.
- Run `php artisan migrate` (NOT `migrate:fresh`!) against local SQLite.
- Keep `public/widget.js` strictly `< 15,360` bytes gzipped and ZERO native `<select>` tags in `resources/js/`.
- Use `ComboSelect.vue`, `HelpPopover.vue` (`[?]`), and `Modal.vue`, with full Light/Dark mode + `--color-primary` theme accents.

## Key invariants

- **Schema:**
  - `sites`: add `recrawl_schedule` (`string(16) default 'manual'`), `next_recrawl_at` (`timestamp nullable indexed`), `business_hours` (`json nullable`, storing `{ enabled: bool, timezone: string, days: { mon..sun: { open: bool, start: '09:00', end: '17:00' } }, online_message: string, offline_message: string }`).
  - `messages`: add `rating` (`tinyInteger nullable`, `1` = helpful, `-1` = unhelpful) and `rated_at` (`timestamp nullable`).
- **Scheduled Re-Crawling:**
  - Plan-gated via `PlanQuotaService`: Free/Starter allow `manual` (and optionally `monthly` on Starter if configured); Pro allows `daily`, `weekly`, `monthly`.
  - Artisan command `sites:dispatch-scheduled-crawls` finds active sites where `recrawl_schedule != 'manual'` and `next_recrawl_at <= now()`, dispatches `CrawlSiteJob`, and advances `next_recrawl_at`. Registered in `routes/console.php` hourly.
- **Ratings (`POST /api/widget/{siteKey}/messages/{message}/rate`):**
  - Enforces Origin whitelist & IP rate limit; verifies `message` belongs to a conversation of that `site` and `role === 'assistant'`.
  - Accepts `{ rating: 1 | -1 }`, saves `rating` & `rated_at`, returns `{ ok: true, rating }`.
  - `widget.js` displays subtle 👍 / 👎 buttons below each assistant reply (excluding initial greeting).
- **Business Hours (`App\Services\BusinessHoursService`):**
  - Evaluates current local time in `site.business_hours.timezone` and returns `{ enabled, is_online, status_message }` inside `GET /api/widget/{siteKey}/config` so `widget.js` displays live online/offline handoff messaging automatically.
- **Knowledge Gap Analytics (`App\Services\KnowledgeGapService`):**
  - Aggregates unanswered & thumbs-down (`rating = -1`) assistant messages per site, normalizes/clusters their preceding visitor questions, and returns the top repeated gaps (`question`, `occurrences`, `unanswered_count`, `thumbs_down_count`, `sample_conversation_id`, `last_seen_at`) surfaced in a **Knowledge Gaps** panel with direct **1-Click Teach**!

## Working rules

- Run `php artisan migrate`, `npm run build`, `php artisan test`, and `node --test tests/js/widget.test.mjs`.
- Update `14-helpkiwi-automation-ratings-and-hours.{stages,notes}.md`.
