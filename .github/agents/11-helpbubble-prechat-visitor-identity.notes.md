# Agent: 11-helpbubble-prechat-visitor-identity — notes

## Context

Mission 11 of HelpBubble AI: Adds optional/required Pre-Chat Visitor Name & Email capture to `widget.js`, Widget Designer, LLM Chat Proxy (AI knows visitor's name safely), and displays visitor identity in Conversations & Leads inbox + detail modal + CSV export.

## Decisions

- Use independent `off` / `optional` / `required` modes for Name and Email so owners can choose zero friction, soft capture (with Skip), or strict lead gating.
- Mark `has_lead = true` when a visitor submits a valid pre-chat email so all captured emails surface under the **Has Lead Email** filter automatically.
- Inject sanitized `visitor_name` in a separate dynamic system message after the static knowledge-base prompt to preserve prompt caching while defending against prompt injection (strips control characters, newlines, and quotes).
- Append `visitor_name,visitor_email` columns to CSV export (with fallback to `lead_name`/`lead_email`) while preserving the existing 16-column prefix.

## Completed

- [x] Added migration `2026_01_01_000014_add_visitor_identity_to_conversations_table.php` and updated `Conversation::$fillable`.
- [x] Added `collect_visitor_name`, `collect_visitor_email`, and `prechat_intro` to `config/helpbubble.php`, `Site::defaultWidgetSettings()`, and `SiteController::updateWidgetSettings()`.
- [x] Persisted `visitor_name`/`visitor_email` (and `has_lead = true` when email provided) in `WidgetApiController@chat` and `handoff`, and passed sanitized `visitor_name` to `LlmProviderService::chatForSite()`.
- [x] Built Shadow DOM Pre-Chat card in `resources/widget/{widget,styles}.js` with validation, Skip button when optional, `sessionStorage` persistence (`hb_visitor_{siteKey}`), handoff form auto-prefill, config `widget_settings` unpacking, and live Designer preview support.
- [x] Added **Pre-Chat Visitor Info** section in `Designer.vue` (`ComboSelect` + `HelpPopover`), and surfaced Visitor Name & clickable `mailto:` Email in `ConversationsInbox.vue`, `ConversationDetailModal.vue`, and `ConversationController` search/CSV.
- [x] Backfilled 1,178 of 3,362 existing local SQLite conversations (~35%) with realistic `visitor_name` & `visitor_email`.
- [x] Verified `php artisan migrate`, `npm run build` (`public/widget.js` = 9,215 bytes gzipped < 15,360), zero `<select>` tags in `resources/js/`, `node --test tests/js/widget.test.mjs` (6/6 passed), and `php artisan test` (122/122 passed, 1,015 assertions).
