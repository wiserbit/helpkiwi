# HelpKiwi — Main Agent Roadmap

- **Project:** HelpKiwi (`https://helpkiwi.com`)
- **Repository:** `/Users/wiserbit/Code/HelpKiwi`
- **GitHub Remote:** `https://github.com/wiserbit/helpkiwi.git` (Public, default branch `main`)
- **Local Dev URL:** `http://localhost:8098/`
- **Worker Backend:** Copilot Chat Subagents (`gemini-4-neon`)

## Completed Missions

- [x] **Missions 1–4 (`helpbubble-foundation-v1`, `helpbubble-ai-engine-v1`, `helpbubble-widget-v1`, `helpbubble-web-ui-v1`)** — Laravel 12 + Inertia Vue 3 + Tailwind scaffold, schema, SSRF-safe crawler, LLM chat proxy, Shadow DOM `widget.js`, Blade SEO site, 10-second live demo, `/author/*` dashboard
- [x] **Mission 5 (`5-helpbubble-admin-and-luna`)** — Role-gated `/admin/*` panel + live DB-configurable AI model settings (`gpt-6-luna` via OpenAI `/v1/responses` + `/v1/chat/completions`)
- [x] **Mission 6 (`6-helpbubble-appearance-and-themes`)** — Synced `System`/`Light`/`Dark` mode between public site & `/author/settings`, full dark-mode coverage
- [x] **Mission 7 (`7-helpbubble-modals-crawl-progress-and-kb-sources`)** — Polished `<dialog>` `Modal.vue`, `CreateSiteModal` + live `CrawlProgressModal`, Add Specific URL (external allowed), `.md`/`.txt` File Upload
- [x] **Mission 8 (`8-helpbubble-account-activity-log`)** — Account Activity Log (`/author/activity`) with automatic owner action instrumentation
- [x] **Mission 9 (`9-helpbubble-visitor-telemetry-and-conversations-api`)** — Visitor telemetry capture (`country_code`, `device_type`, `os_name`, `browser_name`, `language`, `referrer_url`) + scalable paginated global & per-site Conversations API + CSV export
- [x] **Mission 10 (`10-helpbubble-conversations-inbox-ui`)** — Top-level `/author/conversations` sidebar section, shared `ConversationsInbox.vue`, `ConversationDetailModal.vue` with SVG country flags (`flag-icons`), word/token/duration metrics, and inline 1-Click Teach
- [x] **Mission 11 (`11-helpkiwi-prechat-visitor-identity`)** — Pre-Chat Visitor Name & Email capture (`off`/`optional`/`required`), prompt-injection-safe AI name personalization, and Inbox/Modal identity display
- [x] **Mission 12 (`12-helpkiwi-rebrand-and-directory`)** — Full rebrand to **HelpKiwi** (`helpkiwi.com`), directory rename to `/Users/wiserbit/Code/HelpKiwi`, minimalist Kiwi SVG logo & favicon, `config/helpkiwi.php`, `hk_` keys, `window.HelpKiwi`
- [x] **Mission 13 (`13-helpkiwi-ai-quality-and-exclusions`)** — Verified clickable Source Citations, guardrailed Custom AI Instructions, URL/CSS Knowledge Exclusions, and 3-Tier `KnowledgeContextStrategy` engine (Full + Selective BM25 + RAG hook)
- [x] **Mission 14 (`14-helpkiwi-automation-ratings-and-hours`)** — Scheduled Re-Crawling (`sites:dispatch-scheduled-crawls`), 👍/👎 Conversation Ratings, Knowledge Gap Analytics with 1-Click Teach, and Business Hours Smart Handoff
- [x] **Mission 15 (`15-helpkiwi-admin-cost-monitoring`)** — Admin AI Cost & Profitability Monitoring (`/admin/costs`) + editable per-1M-token pricing in `/admin/ai-settings`
- [x] **Mission 16 (`16-helpkiwi-seo-and-landing-pages`)** — `config/seo.php`, `public/og-image.svg`, clean canonicals, JSON-LD, upgraded `/`, `/chat-widget`, `/wordpress`, `/shopify`, `/html`, `PublicSeoTest`, signature luminous Kiwi Green + obsidian contrast

## Upcoming Stages (Not Started Yet)

- [x] **GitHub Initial Commit & Push** — Push clean initial commit to `https://github.com/wiserbit/helpkiwi.git` (`main`) upon user confirmation
- [ ] **Stage 2 Finalizer** — Google & GitHub Social Login, Google Workspace SMTP, PayPal-only Sandbox billing finalization, GA4 + ClickHouse analytics, Docker `compose.yaml` + `scripts/wake.sh` / `sleep.sh`, browser smoke rehearsal
- [ ] **Stage 3 Publisher** — Production `Dockerfile`, dry-run deploy script, and GCP launch (Beta LIVE on `https://helpkiwi.com`!)
- [ ] **Post-Launch v2 Expansion Backlog** — Live human chat takeover, WhatsApp & Telegram integration, Public REST API & webhooks, White-label agency plans, Multiple assistants per website, AI-triggered actions (booking / order status), E-commerce product recommendations, Tier 3 Hybrid RAG (`250K+` token portals), and optional `[OFF_TOPIC]` tagging (documented in `PLAN.md` §9)
