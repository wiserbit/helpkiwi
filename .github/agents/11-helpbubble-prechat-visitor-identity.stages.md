# Agent: 11-helpbubble-prechat-visitor-identity — stages

## Current stage

- [x] Stage 11A — Migration (`visitor_name`, `visitor_email` on `conversations`), `config/helpbubble.php` defaults, and `SiteController::updateWidgetSettings` validation
- [x] Stage 11B — Backend `WidgetApiController@chat` persistence (`has_lead` when email provided) + prompt-injection-safe `visitor_name` context in `LlmProviderService` + `ConversationController` search/list/CSV
- [x] Stage 11C — Shadow DOM `resources/widget/{widget,styles}.js` Pre-Chat card (`off`/`optional`/`required`, validation, Skip, `sessionStorage`, handoff auto-prefill)
- [x] Stage 11D — `Designer.vue` Pre-Chat controls (`ComboSelect` + `HelpPopover` + Live Preview + Reset Default) + display Visitor Name/Email in `ConversationsInbox.vue` & `ConversationDetailModal.vue`
- [x] Stage 11E — Tests, `php artisan migrate`, `npm run build`, `php artisan test`, `node --test tests/js/widget.test.mjs`, and update notes/stages

## Acceptance checks

- [x] `php artisan migrate` succeeds cleanly without wiping local SQLite data
- [x] `npm run build` succeeds and `public/widget.js` < 15,360 bytes gzipped
- [x] `php artisan test` and `node --test tests/js/widget.test.mjs` pass 100%

## Next

- [x] Mission 11 complete and verified.
