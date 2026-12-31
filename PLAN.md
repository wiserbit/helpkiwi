# HelpKiwi (`helpkiwi.com`) - Product & Technical Plan

> Standalone planning handoff for a future dedicated session.
> Official brand: **HelpKiwi** (`https://helpkiwi.com`)

---

## 1. Vision & Core Value Proposition

**HelpKiwi** is a lightweight, 1-line `<script>` AI support & help bubble for any website (WordPress, Shopify, Wix, Squarespace, Laravel, Vue/React, or plain HTML).

Website owners paste their URL (or docs/FAQ), HelpKiwi crawls and distills their pages into clean Markdown, and gives them a single embeddable `<script>` tag. Visitors get instant, accurate, multilingual 24/7 answers grounded strictly in the site's own content - with zero server setup, zero vector DB headaches, and a built-in email handoff when human help is needed.

---

## 2. Unit Economics & Pricing Strategy

Powered by a low-cost, large-context LLM (`~$0.75 / 1M` output tokens + prompt caching):
- Typical small-business website + FAQ + docs = **5K-50K clean Markdown tokens** (fits straight into a 1M context window with prompt caching).
- Cost per 1,000 visitor answers (with prompt caching + stripped Markdown): **~$0.50-$2.00**.
- Undercuts legacy competitors (Intercom Fin at `$0.99/resolution`, Chatbase at `$40-$150/mo`) while maintaining **85%-95% gross margin**.

### Proposed Plans
| Plan | Price | Limits & Features |
| --- | --- | --- |
| **Free** | **$0/mo** | 1 site, up to 15 pages, 100 AI replies/mo, `"Powered by HelpKiwi"` viral badge |
| **Starter** | **$9/mo** | 1 site, up to 50 pages, 2,000 AI replies/mo, remove badge, custom branding, lead/email handoff |
| **Pro** | **$29/mo** | 5 sites, up to 200 pages/site, 10,000 AI replies/mo, weekly auto-recrawl, Unanswered Questions + analytics export |

### Built-in Growth Loop
- Free tier displays a clean **`Powered by HelpKiwi`** link on every embedded widget -> compounding organic acquisition.
- Immediate Day-1 dogfooding & distribution across sibling projects (**WebIntoApp**, **Appiler**, **HtmlSpace**, **Qrela**).

---

## 3. Core Architecture (Laravel + Vue 3 + Shadow DOM Widget)

Follows the proven **Laravel + Vue 3 + Tailwind CSS** structure used across `HtmlSpace`, `Qrela`, and `Appiler` (Homepage + Owner Dashboard + Docs/Help):

1. **Backend (Laravel):**
   - Authentication, user accounts, plans & monthly reply quota tracking, billing (PayPal / Stripe).
   - **Safe Site Crawler:** Crawls URL / `sitemap.xml`, strips HTML boilerplate (navs, footers, scripts, styles) into compact, clean Markdown, and tracks token counts.
   - **LLM Chat Proxy:** OpenAI-compatible provider interface (configurable via `.env` so any model like Luna can be swapped cleanly), prompt caching, per-site `Origin` domain whitelist, per-IP rate limiting, and conversation/lead logging.
   - **Email Handoff Service:** Emails the site owner with the visitor's contact email + a 3-bullet AI summary of the conversation when human help is requested.

2. **Marketing & Owner App (Vue 3 + Tailwind CSS):**
   - Public site (`/`, `/pricing`, `/docs`, `/help`, `/terms`, `/privacy`, `/contact`).
   - Owner Dashboard (Sites, Knowledge Base, Live Widget Designer, Conversations & Leads Inbox, Security & Embed).

3. **Embeddable Widget (`widget.js`, <15 KB gzipped vanilla JS + Shadow DOM):**
   - Single-line install:
     ```html
     <script src="https://helpkiwi.com/widget.js" data-site="hk_xxxx" async></script>
     ```
   - **Shadow DOM isolation** so host site CSS never breaks the bubble (and the bubble never breaks WordPress/Shopify/Wix themes).
   - Automatic RTL/LTR direction detection for Hebrew, Arabic, and multilingual visitors.

---

## 4. Unique Differentiators

1. **10-Second Live Hero Demo (No Signup Required):**
   - Visitor types *their own website URL* on `helpkiwi.com` -> backend crawls 3-5 key pages on the fly -> a live HelpKiwi pops up answering real questions about *their* business immediately.
2. **Whole-Site 1M Context (No Broken RAG Chunking):**
   - Feeds the full distilled site Markdown directly with prompt caching -> understands cross-page facts (e.g., Pricing + Refund Policy) with zero vector database complexity.
3. **Page-Aware Context:**
   - `widget.js` automatically sends `window.location.href` and `document.title` with every message so the bubble knows which page the visitor is currently reading (e.g., `/pricing` vs `/docs`).
4. **"Unanswered Questions" Inbox + 1-Click Teach:**
   - Strict **no-hallucination** system rule: if an answer is not in the site's knowledge base, the bot honestly admits it and offers a 1-click **"Email the team"** form.
   - Unanswered questions surface in a dedicated Dashboard tab where the owner types a 1-sentence answer and clicks **"1-Click Teach Widget"** to add it to the knowledge base immediately.
5. **Auto-Multilingual + Automatic RTL:**
   - Owner's docs can be in English while visitors ask and receive fluent replies in Hebrew, Arabic, Spanish, French, German, etc.
6. **Full-Circle Zero-Bloat Email Handoff & Follow-Up Loop:**
   - **AI Instant Answer** -> **Email Handoff + Click Tracking** (tracks both `"Email the team"` clicks/intent and submitted leads, emailing the owner a 3-bullet AI summary so they can reply from Gmail) -> **Private Team Notes & 1-Click Teach** (owner logs internal follow-up notes inside the conversation modal's **Notes** tab, teaches missing answers back into the Knowledge Base, and clicks **Mark Resolved**).

---

## 5. Public Site Sections (`helpkiwi.com`)

- **`/` Homepage:** Hero with the **10-Second Live URL Demo**, 3-step *"Paste URL -> Customize -> Add 1 `<script>`"* guide, differentiator cards, interactive widget preview, pricing teaser, and FAQ.
- **`/pricing`:** Free (`$0`), Starter (`$9/mo`), and Pro (`$29/mo`) comparison table + FAQ.
- **`/docs` & `/help`:** Copy-paste install guides (HTML, WordPress, Shopify, Wix, Vue/React), knowledge-base optimization tips, JS widget API/events, plus a live HelpKiwi answering questions about HelpKiwi itself.
- **`/terms`, `/privacy`, `/contact`:** Static-SEO legal pages and anti-scraper click-to-reveal contact email.

---

## 6. Owner Dashboard Sections (Vue 3)

1. **Sites Overview:** List of sites, active status, monthly reply usage meter, quick `"Copy <script>"` button.
2. **Knowledge Base:**
   - Crawl by **Website URL / Sitemap** with clean Markdown preview and per-page enable/disable toggles.
   - **Custom Q&A Snippets** & raw Markdown notes (for rules not published on the public site).
   - **"Re-crawl Now"** button + live token budget meter.
3. **Widget Designer (Live Interactive Preview):**
   - Position (`bottom-right` / `bottom-left`), accent color, theme (`light` / `dark` / `auto`), bubble icon/avatar, welcome greeting, 3 starter questions, and tone selector (`Professional` / `Friendly` / `Concise`).
4. **Conversations & Leads Inbox:**
   - Recent visitor chats with filters for **Unanswered** and **Has Lead Email**, plus **1-Click Teach Bubble** directly from any unanswered question.
5. **Security & Embed:**
   - **Allowed Domains whitelist** (prevents anyone from stealing `data-site` keys on unauthorized domains), per-IP rate limits, and 1-line embed snippet.

---

## 7. Security & Engineering Invariants

- **SSRF protection on crawler:** Block private/loopback/link-local IP ranges (`127.0.0.0/8`, `10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`, `169.254.0.0/16`, IPv6 `::1`/`fc00::/7`), enforce `http`/`https` only, cap redirects, response size, and crawl page count per plan.
- **Origin enforcement on chat endpoint:** Verify request `Origin` / `Referer` against the site's `allowed_domains` whitelist before invoking the LLM.
- **Strict rate limiting & quota enforcement:** Per-IP burst limits + per-site monthly reply caps so a single bot/scraper can never run up an API bill.
- **XSS-safe widget rendering:** Never render raw HTML from LLM outputs inside `widget.js` (strict plain text / safe escaped Markdown only).
- **Secrets management:** Never commit API keys, DB credentials, or webhook secrets; configure LLM provider URL, model name, and key via `.env`.

---

## 8. Phased Implementation Roadmap (Ready for `.github/agents/helpkiwi-mvp-v1.*`)

- **Stage 1 - Scaffold & Schema:** Initialize Laravel + Vue 3 + Tailwind project in `/Users/wiserbit/Code/HelpKiwi`, mirror sibling repo conventions (`Qrela` / `HtmlSpace` / `Appiler`), create migrations (`users`, `sites`, `knowledge_pages`, `knowledge_snippets`, `conversations`, `messages`, `leads`, `usage_monthly`).
- **Stage 2 - Auth, Plans & Sites CRUD:** User registration/login, plan quotas, Site CRUD, `hk_` public site key generation, and allowed-domains management.
- **Stage 3 - Safe Crawler & Knowledge Base:** SSRF-safe URL/sitemap fetcher, HTML -> clean Markdown distiller, token estimator, custom Q&A snippets, and re-crawl job.
- **Stage 4 - LLM Chat Proxy & Email Handoff:** OpenAI-compatible provider service with prompt caching, page-aware context, strict no-hallucination prompt, automatic unanswered-question tagging, and owner handoff email notifications.
- **Stage 5 - Shadow DOM `widget.js`:** Standalone <15 KB vanilla JS widget with Shadow DOM styling, custom colors/themes, starter chips, RTL support, `"Powered by HelpKiwi"` badge (for Free plan), and inline email handoff form.
- **Stage 6 - Public Site, 10-Second Live Demo & Owner Dashboard:** Homepage + live no-signup URL demo, Pricing, Docs/Help, Legal/Contact pages, and full Vue Owner Dashboard (Sites, Knowledge Base, Live Widget Designer, Conversations + 1-Click Teach).
- **Stage 7 - Billing, Automated Tests & Deploy Runbook:** PayPal/Stripe subscriptions, `php artisan test` + `npm run typecheck && npm run build` verification, and production deploy runbook.

---

## 9. v2 Future Expansion Roadmap (Post-Launch Backlog)

Intentionally deferred until after v1 beta validation and initial paying customers:

- **Live human chat takeover:** Real-time agent console, human takeover & handback in the same visitor thread, online/offline agent presence (unlocks `/live-chat` and `/shared-inbox` SEO pages).
- **WhatsApp & Telegram integration:** Connect the same site Knowledge Base to WhatsApp Business API and Telegram Bot webhooks.
- **Public REST API & outbound webhooks:** Customer API tokens (Sanctum) for programmatic Knowledge Base sync, conversation exports, and real-time lead/unanswered webhooks.
- **White-label agency plans:** Multi-client workspaces, custom widget script domains (`chat.agencydomain.com/widget.js`), and custom agency branding.
- **Multiple assistants per website:** Separate assistant personas/knowledge scopes per URL section (e.g., Sales on `/pricing`, Technical Support on `/docs`).
- **AI-triggered actions (Tool Calling):** Structured actions such as booking calendar appointments and looking up live order status via owner-configured API endpoints.
- **E-commerce product recommendations:** Live Shopify / WooCommerce catalog sync and in-chat product cards.
- **Tier 3 Hybrid Retrieval (RAG):** Chunked embeddings + keyword reranking via `KnowledgeContextStrategy` for `250K+` token enterprise documentation portals.
- **Optional `[OFF_TOPIC]` prompt tag:** Separate off-topic/jailbreak refusals from real product knowledge gaps once initial rollout signal is collected.

---

## 10. Next-Session Kickoff Prompt

When ready to start building in a new session, open `/Users/wiserbit/Code/HelpKiwi` and say:

> Read `PLAN.md`, inspect our sibling Laravel + Vue project conventions (`Qrela` / `HtmlSpace` / `Appiler`), create the 4-file mission package `.github/agents/helpkiwi-mvp-v1.{instructions,stages,notes,prompt}.md`, and start implementing Stage 1.
