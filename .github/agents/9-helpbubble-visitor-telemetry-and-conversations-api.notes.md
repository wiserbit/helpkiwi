# Agent: 9-helpbubble-visitor-telemetry-and-conversations-api — notes

## Context

Mission 9 of HelpBubble AI: Backend visitor intelligence (`country_code`, `device_type`, `os_name`, `browser_name`, `language`, `referrer_url`) + scalable paginated Conversations & Leads API (global & per-site) + CSV export.

## Decisions

- Avoid eager-loading full message threads on the inbox list page; return `messages_count`, first user question preview, and primary lead email/name on each row, and lazy-load full `messages` + `leads` via `GET /author/conversations/{conversation}` when opening the modal.
- Compute `counts.answered` explicitly (`has_unanswered = false`) alongside `all`, `unanswered`, and `leads` so the category breakdown is immediately clear.

## TODO

- [x] Implement telemetry migration (`2026_01_01_000013_add_visitor_telemetry_to_conversations_table.php`), `VisitorContextParser`, `widget.js` `referrer`/`language` payload fields, and `WidgetApiController@chat` persistence.
- [x] Implement scalable `Author\ConversationController` (`globalIndex`, `index`, `show`, `resolve`, `destroy`, `export`), routes, `ActivityLogService` catalog entries (`conversation.resolved`, `conversation.deleted`), placeholder `Author/Conversations/Index.vue`, and paginator-compatible `Author/Sites/Conversations.vue`.
- [x] Update `DemoHeavyLoadSeeder` and backfill all 3,362 existing local SQLite conversations (`REMAINING_NULL=0`).
- [x] Verify `php artisan migrate`, `npm run build` (`public/widget.js` = 7,885 bytes gzipped), `node --test tests/js/widget.test.mjs` (6/6 passed), and `php artisan test` (119 passed, 962 assertions).
