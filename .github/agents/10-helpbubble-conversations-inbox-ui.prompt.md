# Agent: 10-helpbubble-conversations-inbox-ui — prompt

## Context

Target repo: `/Users/wiserbit/Code/HelpBubble`.
Mission 9 (`9-helpbubble-visitor-telemetry-and-conversations-api`) is complete: visitor telemetry columns (`country_code`, `device_type`, `os_name`, `browser_name`, `language`, `referrer_url`) are stored on `conversations`, and `Author\ConversationController` serves paginated global (`/author/conversations`) & per-site (`/author/sites/{site}/conversations`) inboxes, lazy JSON detail (`GET /author/conversations/{conversation}`), `resolve`, `destroy`, and CSV `export`.

Read:
- `/Users/wiserbit/Code/HelpBubble/.github/agents/10-helpbubble-conversations-inbox-ui.instructions.md`
- `/Users/wiserbit/Code/HelpBubble/.github/agents/9-helpbubble-visitor-telemetry-and-conversations-api.notes.md`
- `/Users/wiserbit/Code/HelpBubble/app/Http/Controllers/Author/ConversationController.php`
- `/Users/wiserbit/Code/HelpBubble/resources/js/Layouts/AuthenticatedLayout.vue`
- `/Users/wiserbit/Code/HelpBubble/resources/js/Components/Modal.vue`
- `/Users/wiserbit/Code/HelpBubble/resources/js/Components/ComboSelect.vue`
- `/Users/wiserbit/Code/HelpBubble/resources/js/Components/HelpPopover.vue`
- `/Users/wiserbit/Code/HelpBubble/resources/js/Pages/Author/Activity/Index.vue`

Always prefix bash commands with `export PATH="/opt/homebrew/bin:/usr/local/bin:$PATH"` if needed.

## Goal

Build the top-level **Conversations & Leads** sidebar section (`/author/conversations`), the shared **`ConversationsInbox.vue`** component (used by both global and per-site views), and the rich **`ConversationDetailModal.vue`** displaying full visitor intelligence (country flag, device, OS, browser, language, referrer), lead summary, and inline 1-Click Teach.

## Scope

1. **Helper (`resources/js/utils/visitorMeta.js`):**
   - `countryFlag(code)` (converts 2-letter ISO code like `US`, `IL`, `DE` into flag emoji `🇺🇸`, `🇮🇱`, `🇩🇪`, fallback `🌐`).
   - `countryName(code)` (uses `Intl.DisplayNames(['en'], { type: 'region' })` with safe fallback).
   - `referrerHost(url)` (extracts clean hostname or returns `'Direct'`).
   - `formatRelativeTime(iso)` (clean human-friendly relative timestamp).
2. **`resources/js/Components/Conversations/ConversationDetailModal.vue`:**
   - Uses `Modal.vue` (`max-width="3xl"`).
   - When `conversationId` prop opens, fetches `GET /author/conversations/{conversation}` via `axios` with clean loading state.
   - Displays:
     - Header: Site name + page title/URL + status pills + close button.
     - **Visitor Profile Strip:** Country Flag + Name, Device (`Desktop`/`Mobile`/`Tablet`), OS, Browser, Language, Referrer (clickable link or `Direct`), and Timestamp.
     - **Lead Handoff Card(s):** Visitor name, `mailto:` link, visitor message, and 3-Bullet AI Summary.
     - **Scrollable Chat Thread:** Clean Light/Dark user & assistant bubbles + inline **1-Click Teach Bubble** form (with `HelpPopover` `[?]` tooltips!) that posts to `author.sites.conversations.teach`, updates the modal thread, and emits `updated` so the inbox refreshes!
     - Footer actions: **Mark Resolved** (if `has_unanswered`), **Delete Conversation** (inline confirmation or confirm step), and **Close**.
3. **Shared `resources/js/Components/Conversations/ConversationsInbox.vue`:**
   - Props: `conversations` (paginated object), `counts` (`{ all, answered, unanswered, leads }`), `filters`, `site` (nullable — null in global mode), `siteOptions` (array in global mode).
   - Category pills (`All`, `Answered`, `Unanswered`, `Has Lead Email`) with counts.
   - Toolbar using `ComboSelect.vue` ONLY (zero raw `<select>` tags!): Search input (debounced or submit), Site `ComboSelect` (global mode), Device `ComboSelect` (`All Devices`, `Desktop`, `Mobile`, `Tablet`), Sort `ComboSelect` (`Latest`, `Most Messages`, `Oldest`) + Asc/Desc toggle button, Per-Page `ComboSelect` (`10 / 25 / 50 / page`), Clear Filters, and **Export CSV** link/button preserving current filters.
   - Friendly, scannable rows with Country Flag + Device/OS/Browser badges, site pill (global mode), first visitor question preview, page title/URL, message count, status pills (`Answered`/`Unanswered`/`Lead`), lead email, relative time, and quick actions (`View`, `Resolve`, `Delete`). Clicking any row opens `ConversationDetailModal.vue`!
   - Full server-side pagination bar (`Showing X–Y of Z conversations`, `Prev` / page links / `Next`).
4. **Pages & Sidebar:**
   - Build `resources/js/Pages/Author/Conversations/Index.vue` rendering `ConversationsInbox.vue` in global mode.
   - Refactor `resources/js/Pages/Author/Sites/Conversations.vue` to render `SiteTabs` + `ConversationsInbox.vue` in site-scoped mode.
   - Add `Conversations & Leads` sidebar nav item in `AuthenticatedLayout.vue` right after `Sites` (linking to `author.conversations.index`).
5. **Verification:**
   - Verify ZERO `<select>` tags in `resources/js/`.
   - Run `npm run build`, `php artisan test`, and `node --test tests/js/widget.test.mjs`.
   - Update `10-helpbubble-conversations-inbox-ui.{stages,notes}.md`.

## Acceptance checks

1. `npm run build` succeeds and `public/widget.js` < 15,360 bytes gzipped.
2. `php artisan test` passes 100%.
3. Both `/author/conversations` and `/author/sites/{site}/conversations` render cleanly in Light and Dark modes.
