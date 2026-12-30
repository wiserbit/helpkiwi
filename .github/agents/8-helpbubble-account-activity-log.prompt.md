# Agent: 8-helpbubble-account-activity-log — prompt

## Context

Target repo: `/Users/wiserbit/Code/HelpBubble`.
PHP 8.5.13 & Node v26.8.1 are at `/opt/homebrew/bin`. Always prefix bash commands with `export PATH="/opt/homebrew/bin:/usr/local/bin:$PATH"` if needed.
Read:
- `/Users/wiserbit/Code/HelpBubble/.github/agents/8-helpbubble-account-activity-log.instructions.md`
- `/Users/wiserbit/Code/HelpBubble/routes/web.php`
- `/Users/wiserbit/Code/HelpBubble/resources/js/Layouts/AuthenticatedLayout.vue`
- `/Users/wiserbit/Code/HelpBubble/resources/js/Components/ComboSelect.vue`
- `/Users/wiserbit/Code/HelpBubble/app/Http/Controllers/Author/SiteController.php`
- `/Users/wiserbit/Code/HelpBubble/app/Http/Controllers/Author/KnowledgeBaseController.php`
- `/Users/wiserbit/Code/HelpBubble/app/Http/Controllers/Author/SnippetController.php`
- `/Users/wiserbit/Code/HelpBubble/app/Http/Controllers/Author/ConversationTeachController.php`
- `/Users/wiserbit/Code/HelpBubble/app/Http/Controllers/Author/BillingController.php`

CRITICAL: Run `php artisan migrate` (NOT `migrate:fresh`!) against local SQLite so existing sites & crawled HTMLSpace pages stay intact.

## Goal

Deliver a complete, polished **Account Activity Log (`/author/activity`)** that automatically records every key owner operation and lets users search, filter (by event, site, outcome), and paginate their full history.

## Scope

1. **Migration & Model:**
   - Migration `2026_01_01_000012_create_account_activities_table.php` (`id`, `user_id`, `site_id` nullable `nullOnDelete`, `site_name` nullable, `event`, `outcome` default `'succeeded'`, `title`, `summary` nullable, `metadata` json nullable, `ip_address` nullable, `created_at` timestamp).
   - `App\Models\AccountActivity` (`user()`, `site()`, casts for `metadata` array and `created_at` datetime, `$timestamps = false`).
   - `App\Services\ActivityLogService` with `record(...)` and `eventCatalog(): array` (mapping event keys to readable labels).
2. **Instrument Owner Controllers:**
   - Record activities cleanly in `SiteController` (`site.created`, `site.updated`, `site.deleted`, `site.key_regenerated`, `site.widget_updated`, `site.domains_updated`), `KnowledgeBaseController` (`kb.crawled`, `kb.url_added`, `kb.file_uploaded`, `kb.page_toggled`, `kb.page_deleted`), `SnippetController` (`snippet.created`, `snippet.updated`, `snippet.deleted`), `ConversationTeachController` (`conversation.taught`), `BillingController` (`plan.changed`, `plan.checkout_started`), `ProfileController` (`profile.updated`), and `Auth\PasswordController` (`password.updated`).
3. **Controller & Route:**
   - `App\Http\Controllers\Author\ActivityController` (`GET /author/activity` named `author.activity.index`).
   - Supports filters: `q` (search title/summary/site_name), `event`, `site_id` (validated to belong to user), `outcome` (`succeeded`|`failed`|`info`), `per_page` (`10`, `25`, `50`; default `25`).
   - Returns paginated `activities`, `filters`, `eventOptions`, `siteOptions`, and `summary` (total events, last 7 days count).
4. **Vue UI (`resources/js/Pages/Author/Activity/Index.vue`) & Sidebar:**
   - Add `Activity Log` link (`ClockIcon` or `ClipboardDocumentListIcon`) in `AuthenticatedLayout.vue` between `Sites` and `Plans & Billing`.
   - Build `Author/Activity/Index.vue` using `ComboSelect.vue` (zero raw `<select>` tags!), full Light/Dark mode + `--color-primary` accents:
     - Top summary strip (Total Logged Operations, Last 7 Days)
     - Filter toolbar (Search + Event `ComboSelect` + Site `ComboSelect` + Outcome `ComboSelect` + Per-Page `ComboSelect` + Clear Filters)
     - Clean activity timeline/table rows with outcome badge (`Succeeded`/`Failed`/`Info`), event pill, title, summary, site link (or deleted site name badge), formatted timestamp, and expandable JSON/key-value metadata toggle
     - Pagination bar (`Prev` / page numbers / `Next` + `Showing X–Y of Z`).
5. **Seeder & Local Sample Data:**
   - Update `DatabaseSeeder` to seed realistic `account_activities` for `demo@helpbubbleai.com`.
   - After running `php artisan migrate`, also insert 4–5 realistic activity rows for the existing local `demo@helpbubbleai.com` user (referencing its existing sites) if it has 0 rows, so `/author/activity` is immediately populated.
6. **Tests & Verification:**
   - Add `tests/Feature/Author/AccountActivityTest.php` verifying:
     - Owner actions (`site.created`, `kb.url_added`, `kb.file_uploaded`, `snippet.created`, `conversation.taught`, `site.deleted`) automatically log `AccountActivity` rows.
     - `/author/activity` filters (`q`, `event`, `site_id`, `outcome`, `per_page`) and pagination work.
     - Strict user isolation (User B never sees User A's activities even if passing User A's `site_id`).
   - Run `php artisan migrate`, `npm run build`, `php artisan test`, and `node --test tests/js/widget.test.mjs`.
   - Update `8-helpbubble-account-activity-log.{stages,notes}.md`.

## Acceptance checks

1. `php artisan migrate` succeeds cleanly without wiping local SQLite data.
2. `npm run build` succeeds and `public/widget.js` < 15,360 bytes gzipped.
3. `php artisan test` passes 100%.
