# Agent: 10-helpbubble-conversations-inbox-ui

## Mission

Build the top-level **Conversations & Leads** dashboard section (`/author/conversations`), the shared **`ConversationsInbox.vue`** component (used by both `/author/conversations` and `/author/sites/{site}/conversations`), and the polished **`ConversationDetailModal.vue`** (with Visitor Profile Strip, Country Flags, Lead Summary, and inline 1-Click Teach) in `/Users/wiserbit/Code/HelpBubble`.

## Boundaries

- Only modify files inside `/Users/wiserbit/Code/HelpBubble`.
- Use our house UI kit strictly: `ComboSelect.vue` (ZERO native `<select>` tags!), `Modal.vue`, `HelpPopover.vue` (`[?]` tooltips on Teach form inputs), full Light/Dark mode + `--color-primary` theme accents.
- Do NOT break `public/widget.js` (`< 15,360` bytes gzipped) or existing tests.

## Key invariants

- **Top-Level Sidebar Navigation (`AuthenticatedLayout.vue`):**
  - Add `Conversations & Leads` (`ChatBubbleLeftRightIcon`) pointing to `author.conversations.index` right after `Sites` (active on `author.conversations.*`).
- **Shared Component (`resources/js/Components/Conversations/ConversationsInbox.vue`):**
  - Used by BOTH `resources/js/Pages/Author/Conversations/Index.vue` (global across all sites, shows `Site:` `ComboSelect` filter + site badge per row) AND `resources/js/Pages/Author/Sites/Conversations.vue` (scoped to one site).
  - **Category Pills with accurate counts:** `All`, `Answered`, `Unanswered`, `Has Lead Email`.
  - **Toolbar (`ComboSelect.vue` only):** Search input, Site filter (global mode), Device filter (`All Devices`, `Desktop`, `Mobile`, `Tablet`), Sort (`Latest`, `Most Messages`, `Oldest`) + Asc/Desc toggle, Per-Page (`10 / 25 / 50 / page`), Clear Filters, and **Export CSV** button (`author.conversations.export` preserving active filters!).
  - **Rich, Friendly Rows:** Country flag emoji + country code, device/OS/browser mini-badges, first visitor question preview, page title/URL, site badge (global mode), message count, status pills (`Answered` / `Unanswered` / `Lead`), lead email (if any), relative timestamp, and quick actions (`View`, `Mark Resolved` if unanswered, `Delete`).
  - **Server-Side Pagination Bar:** `Showing X–Y of Z conversations` + `Prev` / page numbers / `Next`.
- **Detail Modal (`resources/js/Components/Conversations/ConversationDetailModal.vue`):**
  - Built on `Modal.vue` (`max-width="3xl"`).
  - Lazy-loads full conversation (`GET /author/conversations/{conversation}`) with clean skeleton/spinner state.
  - **Visitor Profile Strip:** Country Flag + Country Name (e.g. `🇺🇸 United States`, `🇮🇱 Israel`), Device (`Desktop`/`Mobile`/`Tablet`), OS, Browser, Language, Referrer (clickable external link or `Direct`), Current Page URL, and Timestamp.
  - **Lead Card(s):** Name, clickable `mailto:`, visitor message, and 3-Bullet AI Summary.
  - **Full Scrollable Chat Thread:** Styled user/assistant bubbles, unanswered alert bar + inline **1-Click Teach Bubble** form (with `HelpPopover` tooltips) that refreshes the modal thread & list on save.
  - **Footer Operations:** `Mark Resolved` (when unanswered), `Delete Conversation` (with confirmation), and `Close`.

## Working rules

- Run `npm run build`, `php artisan test`, and `node --test tests/js/widget.test.mjs`.
- Update `10-helpbubble-conversations-inbox-ui.{stages,notes}.md`.
