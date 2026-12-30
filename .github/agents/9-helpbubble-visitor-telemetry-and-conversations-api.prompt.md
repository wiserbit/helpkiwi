# Agent: 9-helpbubble-visitor-telemetry-and-conversations-api — prompt

## Context

Target repo: `/Users/wiserbit/Code/HelpBubble`.
PHP 8.5.13 & Node v26.8.1 are at `/opt/homebrew/bin`. Always prefix bash commands with `export PATH="/opt/homebrew/bin:/usr/local/bin:$PATH"` if needed.
Read:
- `/Users/wiserbit/Code/HelpBubble/.github/agents/9-helpbubble-visitor-telemetry-and-conversations-api.instructions.md`
- `/Users/wiserbit/Code/HelpBubble/app/Models/Conversation.php`
- `/Users/wiserbit/Code/HelpBubble/app/Http/Controllers/Api/WidgetApiController.php`
- `/Users/wiserbit/Code/HelpBubble/app/Http/Controllers/Author/ConversationController.php`
- `/Users/wiserbit/Code/HelpBubble/app/Services/ActivityLogService.php`
- `/Users/wiserbit/Code/HelpBubble/resources/widget/widget.js`
- `/Users/wiserbit/Code/HelpBubble/routes/web.php`

CRITICAL: Run `php artisan migrate` (NOT `migrate:fresh`!) against local SQLite so existing sites & 3,362 conversations stay intact.

## Goal

Deliver full Visitor Telemetry capture (`country_code`, `device_type`, `os_name`, `browser_name`, `language`, `referrer_url`, `visitor_ip_hash`) in backend + `widget.js`, upgrade `Author\ConversationController` to a scalable paginated global & per-site API (lazy-load `show`, `resolve`, `destroy`, CSV `export`), backfill local demo conversations, and pass all tests.

## Scope

1. **Migration & Model:**
   - Migration `2026_01_01_000013_add_visitor_telemetry_to_conversations_table.php` adding `country_code`, `device_type`, `os_name`, `browser_name`, `language`, `referrer_url`, `visitor_ip_hash`.
   - Update `App\Models\Conversation` `$fillable`.
2. **Visitor Telemetry Capture:**
   - Create `App\Services\VisitorContextParser` parsing `Request` + optional payload `language`/`referrer` into `country_code`, `device_type` (`desktop`|`mobile`|`tablet`|`unknown`), `os_name`, `browser_name`, `language`, `referrer_url`, `visitor_ip_hash`.
   - Update `resources/widget/widget.js` to send `referrer: document.referrer || null` and `language: navigator.language || null` on chat requests.
   - Update `WidgetApiController@chat` to validate optional `referrer` & `language` and persist parsed telemetry on `Conversation`.
3. **Scalable `Author\ConversationController` & Routes:**
   - `GET /author/conversations` (`author.conversations.index`) → renders `Author/Conversations/Index` (create a minimal placeholder `resources/js/Pages/Author/Conversations/Index.vue` if needed so Inertia tests & `npm run build` pass cleanly; Mission 10 will build the full polished UI).
   - `GET /author/sites/{site}/conversations` (`author.sites.conversations`) → renders `Author/Sites/Conversations` with the exact same paginated shape!
   - Query params: `q` (search message content, lead email/name, page URL/title, country_code, visitor_session_id), `category` (also accept legacy `filter` param: `all` | `answered` | `unanswered` | `leads`), `site_id` (global only, owner-scoped), `device` (`desktop` | `mobile` | `tablet`), `sort` (`latest` | `messages` | `oldest`), `dir` (`desc` | `asc`), `per_page` (`10` | `25` | `50`, default `25`).
   - Return `conversations` as Laravel `LengthAwarePaginator` where each row includes `id`, `site_id`, `site` (`id`, `name`), `visitor_session_id`, `page_url`, `page_title`, `has_unanswered`, `has_lead`, `last_message_at`, `created_at`, `country_code`, `device_type`, `os_name`, `browser_name`, `language`, `referrer_url`, `messages_count`, `preview_question` (first user message content), `lead_email`, `lead_name` (from latest lead).
   - Return accurate `counts`: `{ all, answered, unanswered, leads }`.
   - `GET /author/conversations/{conversation}` (`author.conversations.show`) → authorizes owner via `SitePolicy`, returns JSON `{ conversation }` with full `messages`, `leads`, and `site`.
   - `PATCH /author/conversations/{conversation}/resolve` (`author.conversations.resolve`) → authorizes owner, clears `has_unanswered` on conversation & `unanswered` on its messages, logs `conversation.resolved` in `ActivityLogService`, returns JSON or redirect.
   - `DELETE /author/conversations/{conversation}` (`author.conversations.destroy`) → authorizes owner, deletes conversation, logs `conversation.deleted` in `ActivityLogService`, returns JSON or redirect.
   - `GET /author/conversations/export` (`author.conversations.export`) → streams CSV of filtered owner conversations/leads.
   - Register `conversation.resolved` and `conversation.deleted` in `ActivityLogService::eventCatalog()`.
4. **Seeder & Local Backfill:**
   - Update `DemoHeavyLoadSeeder` to include realistic `country_code` (`US`, `IL`, `GB`, `DE`, `FR`, `CA`, `BR`, `JP`, `AU`, `ES`), `device_type`, `os_name`, `browser_name`, `language`, and `referrer_url` (Google, LinkedIn, GitHub, X, Direct).
   - Run a one-time tinker/command backfill on local SQLite so all existing conversations where `country_code IS NULL` get realistic telemetry immediately.
5. **Tests & Verification:**
   - Add `tests/Unit/VisitorContextParserTest.php` and `tests/Feature/Author/ConversationsInboxApiTest.php` (covering global & per-site pagination, search, `answered`/`unanswered`/`leads` counts, lazy `show`, `resolve`, `destroy`, CSV `export`, and strict cross-user `403` isolation).
   - Update `DashboardPagesTest.php` if needed for the paginated `conversations.data` prop shape.
   - Run `php artisan migrate`, `npm run build`, `php artisan test`, and `node --test tests/js/widget.test.mjs`.
   - Update `9-helpbubble-visitor-telemetry-and-conversations-api.{stages,notes}.md`.

## Acceptance checks

1. `php artisan migrate` succeeds cleanly without wiping local SQLite data.
2. `npm run build` succeeds and `public/widget.js` < 15,360 bytes gzipped.
3. `php artisan test` and `node --test tests/js/widget.test.mjs` pass 100%.
