# Agent: 10-helpbubble-conversations-inbox-ui — notes

## Context

Mission 10 of HelpBubble AI: Frontend for the top-level Conversations & Leads section (`/author/conversations`), shared `ConversationsInbox.vue`, and `ConversationDetailModal.vue` with rich Visitor Profile Strip (country flag, device, OS, browser, language, referrer).

## Decisions

- Use Unicode regional-indicator flag emojis (`countryCodeToFlag('US') -> '🇺🇸'`) + readable country names in `resources/js/utils/visitorMeta.js` so flags render crisply everywhere with zero extra CSS/image bundle weight.
- Keep `ConversationDetailModal.vue` lazy-loading messages on click so rendering 25–50 rows in the inbox stays instant.

## TODO

- [x] Build `resources/js/utils/visitorMeta.js`, `resources/js/Components/Conversations/ConversationDetailModal.vue`, and `resources/js/Components/Conversations/ConversationsInbox.vue`.
- [x] Wire global `/author/conversations` (`Author/Conversations/Index.vue`), per-site `/author/sites/{site}/conversations` (`Author/Sites/Conversations.vue`), and `Conversations & Leads` sidebar nav item in `AuthenticatedLayout.vue`.
- [x] Verify ZERO `<select>` tags in `resources/js/`, `npm run build` (`public/widget.js` = 7,885 bytes gzipped), `node --test tests/js/widget.test.mjs` (6/6 passed), and `php artisan test` (119 passed, 962 assertions).
