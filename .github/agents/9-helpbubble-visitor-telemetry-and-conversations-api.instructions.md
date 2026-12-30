# Agent: 9-helpbubble-visitor-telemetry-and-conversations-api

## Mission

Implement Visitor Telemetry capture (`country_code`, `device_type`, `os_name`, `browser_name`, `language`, `referrer_url`, `visitor_ip_hash`) and the scalable, paginated global + per-site **Conversations & Leads API** (including lazy-load detail, Mark Resolved, Delete, and CSV Export) in `/Users/wiserbit/Code/HelpBubble`.

## Boundaries

- Only modify files inside `/Users/wiserbit/Code/HelpBubble`.
- Run `php artisan migrate` (NOT `migrate:fresh`!) against local SQLite so existing sites and 3,362 demo conversations are preserved.
- Keep `public/widget.js` strictly `< 15,360` bytes gzipped and all `tests/js/widget.test.mjs` passing.
- Do NOT build the new Inertia Vue UI pages yet (owned by Mission 10); keep existing `Author/Sites/Conversations.vue` compiling cleanly with `npm run build` and existing tests green (or update tests/props compatibly).

## Key invariants

- **Migration (`conversations` columns):**
  - `country_code` string(2) nullable indexed
  - `device_type` string(16) nullable indexed (`desktop`|`mobile`|`tablet`|`bot`|`unknown`)
  - `os_name` string(40) nullable
  - `browser_name` string(40) nullable
  - `language` string(20) nullable
  - `referrer_url` string(500) nullable
  - `visitor_ip_hash` string(64) nullable
- **Widget telemetry (`resources/widget/widget.js`):**
  - Include `referrer: document.referrer || null` and `language: navigator.language || null` in `POST /api/widget/{siteKey}/chat`.
- **Backend `VisitorContextParser`:**
  - Parses `User-Agent` into `device_type`, `os_name`, `browser_name`.
  - Extracts `language` from payload or `Accept-Language` header (sanitized, max 20 chars).
  - Extracts 2-letter uppercase `country_code` from `CF-IPCountry`, `X-AppEngine-Country`, or `X-Country-Code` headers (ignoring `XX`/`T1`).
  - Sanitizes `referrer_url` (`http`/`https` only, max 500 chars) and computes salted SHA-256 `visitor_ip_hash`.
- **Scalable Conversations Endpoints (all strictly authorized to owner's sites via `SitePolicy`):**
  - `GET /author/conversations` (`author.conversations.index`) — global inbox across all owner sites.
  - `GET /author/sites/{site}/conversations` (`author.sites.conversations`) — per-site inbox.
  - Both return paginated `conversations` (`paginate($perPage)` with `messages_count`, `preview_message`, `lead_email`, `lead_name`, and visitor telemetry columns — NO `limit(50)` cap and NO eager-loading all messages!), accurate `counts` (`all`, `answered`, `unanswered`, `leads`), `filters` (`q`, `category`, `site_id`, `device`, `sort`, `dir`, `per_page`), and `siteOptions` (global).
  - `GET /author/conversations/{conversation}` (`author.conversations.show`) — returns JSON `{ conversation }` with full ordered `messages`, `leads`, and `site` for lazy-loading inside the modal.
  - `PATCH /author/conversations/{conversation}/resolve` (`author.conversations.resolve`) — marks `conversation.has_unanswered = false` and its unanswered messages `unanswered = false`, logs `conversation.resolved` via `ActivityLogService`.
  - `DELETE /author/conversations/{conversation}` (`author.conversations.destroy`) — deletes conversation, logs `conversation.deleted` via `ActivityLogService`.
  - `GET /author/conversations/export` (`author.conversations.export`) — streams CSV (`text/csv`) of filtered conversations/leads (`id, site, date, status, country, device, os, browser, language, referrer, page_url, messages_count, first_question, lead_name, lead_email, ai_summary`).
- **Backfill local SQLite:** Populate realistic `country_code`, `device_type`, `os_name`, `browser_name`, `language`, `referrer_url` onto all existing conversations in local SQLite (and update `DemoHeavyLoadSeeder` to include telemetry going forward).

## Working rules

- Run `php artisan migrate`, `npm run build`, `php artisan test`, and `node --test tests/js/widget.test.mjs`.
- Update `9-helpbubble-visitor-telemetry-and-conversations-api.{stages,notes}.md`.
