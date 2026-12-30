# Agent: helpbubble-ai-engine-v1

## Mission

Implement Stages 3–4 of **HelpBubble AI** in `/Users/wiserbit/Code/HelpBubble`:
- SSRF-safe URL & `sitemap.xml` crawler + HTML-to-clean-Markdown distiller + token estimator + Custom Q&A snippets + re-crawl job.
- OpenAI-compatible LLM Chat Proxy with prompt caching, page-aware context, strict no-hallucination prompt, automatic unanswered-question tagging, Origin whitelist enforcement, per-IP rate limiting, per-site monthly reply quota enforcement, Email Handoff with 3-bullet AI summary, and 10-second Live Demo crawl/chat endpoints.

## Boundaries

- Only modify backend PHP files (`app/`, `routes/api.php`, `routes/web.php` for author KB/conversation/teach endpoints, `resources/views/emails/`, `tests/`), plus `helpbubble-ai-engine-v1.{notes,stages}.md`.
- Do NOT touch `resources/widget/` or `public/widget.js` (owned by `helpbubble-widget-v1`).
- Do NOT build Vue dashboard UI pages (owned by `helpbubble-web-ui-v1`).

## Key invariants

- **SSRF protection (`SsrfUrlValidator`):**
  - Allow ONLY `http` and `https` schemes.
  - Resolve DNS hostnames and reject any private, loopback, link-local, multicast, or reserved IPv4/IPv6 ranges (`127.0.0.0/8`, `10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`, `169.254.0.0/16`, `0.0.0.0/8`, `::1`, `fc00::/7`, `fe80::/10`).
  - Cap redirects (max 3, re-validating every redirect target), response size (max 2 MB), timeout (10s), and max pages per plan (`free: 15`, `starter: 50`, `pro: 200`).
- **Markdown distiller (`HtmlToMarkdownDistiller`):**
  - Strip `<script>`, `<style>`, `<noscript>`, `<nav>`, `<header>`, `<footer>`, `<aside>`, `<svg>`, `<iframe>`, forms, and boilerplate noise.
  - Preserve headings, lists, links, tables, and paragraphs as compact clean Markdown.
  - Estimate tokens (`ceil(mb_strlen($text) / 4)`).
- **Widget & Demo API contracts:**
  - `GET /api/widget/{siteKey}/config` — Checks `Origin`/`Referer` against `site.allowed_domains` (when non-empty), returns JSON `{ site_key, name, widget_settings, show_badge, handoff_enabled }`.
  - `POST /api/widget/{siteKey}/chat` — Checks Origin whitelist, per-IP rate limit, and monthly quota (`usage_monthly`). Sends full enabled `knowledge_pages` + `knowledge_snippets` Markdown to `LlmProviderService` with page context (`page_url`, `page_title`) and strict no-hallucination prompt. Detects `[UNANSWERED]` marker, strips marker from visitor reply, flags `message.unanswered = true` and `conversation.has_unanswered = true`, increments `usage_monthly`, and returns `{ reply, conversation_id, message_id, unanswered, offer_handoff }`.
  - `POST /api/widget/{siteKey}/handoff` — Validates `{ conversation_id, visitor_email, visitor_name, message }`, generates 3-bullet AI summary (with deterministic fallback if LLM unavailable), creates `Lead`, marks `conversation.has_lead = true`, emails site owner (`LeadHandoffMail`), returns `{ ok: true, lead_id }`.
  - `POST /api/demo/crawl` — IP-throttled, SSRF-checked, crawls up to 5 pages from `{ url }`, stores distilled Markdown in Laravel Cache for 30 minutes under a random `demo_token`, returns `{ demo_token, site_title, pages_crawled, token_count, pages: [{url, title}] }`.
  - `POST /api/demo/chat` — IP-throttled, accepts `{ demo_token, message, history }`, answers strictly from cached demo Markdown, returns `{ reply, unanswered }`.
- **Owner KB & Inbox endpoints (under `/author/*`):**
  - `POST /author/sites/{site}/crawl` (triggers crawl / dispatches `CrawlSiteJob`)
  - `PATCH /author/sites/{site}/pages/{page}` (toggle `enabled`)
  - `DELETE /author/sites/{site}/pages/{page}`
  - `POST /author/sites/{site}/snippets`, `PATCH /author/sites/{site}/snippets/{snippet}`, `DELETE /author/sites/{site}/snippets/{snippet}`
  - `POST /author/sites/{site}/conversations/{conversation}/teach` (1-Click Teach Bubble: creates `knowledge_snippet` with `source = 'teach'` and marks unanswered messages resolved)

## Working rules

- Write thorough unit and feature tests using `Http::fake()` and `Mail::fake()` so all tests run offline deterministically.
- Update `helpbubble-ai-engine-v1.notes.md` and `helpbubble-ai-engine-v1.stages.md` before finishing.
