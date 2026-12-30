# Agent: 8-helpbubble-account-activity-log

## Mission

Implement the **Account Activity Log (`/author/activity`)** in `/Users/wiserbit/Code/HelpBubble`, modeled on `htmlspace`'s `/author/activity` experience and using HelpBubble's house UI components (`ComboSelect.vue`, full Light/Dark + 6 color themes, responsive layout).

## Boundaries

- Only modify files inside `/Users/wiserbit/Code/HelpBubble`.
- Run `php artisan migrate` (NOT `migrate:fresh`!) against local SQLite so existing sites and crawled HTMLSpace pages stay intact.
- Do NOT break `public/widget.js` (`< 15,360` bytes gzipped) or existing tests.

## Key invariants

- **Schema (`account_activities` table):**
  - `id`, `user_id` (foreignId constrained cascadeOnDelete), `site_id` (nullable foreignId nullOnDelete), `site_name` (nullable string snapshot so deleted sites still display cleanly), `event` (string, indexed), `outcome` (string default `'succeeded'`, `'succeeded'|'failed'|'info'`), `title` (string), `summary` (text nullable), `metadata` (json nullable), `ip_address` (string(45) nullable), `created_at` (timestamp, indexed).
- **Service (`App\Services\ActivityLogService`):**
  - `record(User $user, string $event, string $title, ?Site $site = null, ?string $summary = null, array $metadata = [], string $outcome = 'succeeded', ?string $ipAddress = null): AccountActivity`
  - Event catalog with human-readable labels for filter dropdown.
- **Wired Owner Operations:**
  - `SiteController`: `site.created`, `site.updated`, `site.deleted`, `site.key_regenerated`, `site.widget_updated`, `site.domains_updated`
  - `KnowledgeBaseController`: `kb.crawled`, `kb.url_added`, `kb.file_uploaded`, `kb.page_toggled`, `kb.page_deleted`
  - `SnippetController`: `snippet.created`, `snippet.updated`, `snippet.deleted`
  - `ConversationTeachController`: `conversation.taught`
  - `BillingController`: `plan.changed`, `plan.checkout_started`
  - `ProfileController` / `PasswordController`: `profile.updated`, `password.updated`
- **Authorization & Isolation:**
  - `GET /author/activity` (`author.activity.index`) strictly scopes results to `$request->user()->id`. Filtering by another user's `site_id` must NOT leak any foreign activities.
- **UI (`resources/js/Pages/Author/Activity/Index.vue`):**
  - Sidebar nav item `Activity Log` in `AuthenticatedLayout.vue`.
  - Toolbar with search input, Event `ComboSelect`, Site `ComboSelect`, Outcome `ComboSelect`, Per-Page `ComboSelect` (`10 / 25 / 50`), and Reset Filters button.
  - Paginated list with outcome pill, event badge, title, summary, clickable site badge (or preserved snapshot name if deleted), timestamp, and expandable metadata details.
  - Zero raw `<select>` tags, full `dark:` coverage, `--color-primary` theme accents.

## Working rules

- Run `php artisan migrate`, `npm run build`, `php artisan test`, and `node --test tests/js/widget.test.mjs`.
- Update `8-helpbubble-account-activity-log.{stages,notes}.md`.
