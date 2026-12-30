# Agent: helpbubble-mvp-v1

## Mission

Umbrella coordinator for **HelpBubble AI** (`helpbubbleai.com`) in `/Users/wiserbit/Code/HelpBubble`.
Coordinate 4 focused execution missions (`helpbubble-foundation-v1`, `helpbubble-ai-engine-v1`, `helpbubble-widget-v1`, `helpbubble-web-ui-v1`) to deliver a complete, verified, first-run-ready MVP matching the sibling Laravel 12 + Inertia + Vue 3 + Tailwind conventions used in `Qrela` and `HtmlSpace`.

## Boundaries

- Only modify files inside `/Users/wiserbit/Code/HelpBubble`.
- Never commit secrets, API keys, or `.env` files.
- Do not modify sibling repositories (`qrela`, `htmlspace`, `appiler`, `webintoappv3`).

## Key invariants

- **Stack parity:** Laravel 12, Inertia.js (`@inertiajs/vue3`), Vue 3, Tailwind CSS, Vite, Laravel Breeze auth, Sanctum, Ziggy, `@heroicons/vue`.
- **Site split:** Public marketing/docs/legal pages (`/`, `/pricing`, `/docs`, `/help`, `/help/{slug}`, `/terms`, `/privacy`, `/contact`) are SEO-friendly server-rendered Blade views; authenticated Owner Dashboard is Inertia + Vue 3 under `/author/*` (with `/dashboard` redirecting to `/author/dashboard`).
- **Widget isolation:** `public/widget.js` is a standalone `<15 KB` gzipped vanilla JS + Shadow DOM bundle with zero Vue/Inertia runtime dependency.
- **Public site key format:** `hb_` followed by 24 random lowercase alphanumeric characters (`hb_xxxxxxxxxxxxxxxxxxxxxxxx`).
- **Shared API contracts:**
  - `GET /api/widget/{siteKey}/config` — Public widget config (CORS + Origin whitelist checked), returns site branding, theme, position, greeting, starter questions, tone, show_badge (true on Free plan), handoff_enabled.
  - `POST /api/widget/{siteKey}/chat` — Public chat endpoint (Origin whitelist + per-IP throttle + monthly quota), accepts `{ message, session_id, page_url, page_title }`, returns `{ reply, conversation_id, message_id, unanswered, offer_handoff }`.
  - `POST /api/widget/{siteKey}/handoff` — Public email handoff endpoint, accepts `{ conversation_id, visitor_email, visitor_name, message }`, sends owner email with 3-bullet AI summary and stores `leads` row.
  - `POST /api/demo/crawl` — Public 10-second live demo endpoint (IP rate-limited, SSRF-protected), crawls up to 5 pages on the fly into a short-lived cache token `demo_token`.
  - `POST /api/demo/chat` — Public 10-second live demo chat endpoint (IP rate-limited), answers using the cached `demo_token` Markdown.
- **Security invariants:** SSRF IPv4/IPv6 private/loopback/link-local blocking on crawler, `Origin`/`Referer` whitelist on chat/config endpoints, per-IP rate limiting + monthly reply quotas, strict XSS-safe rendering in `widget.js` (no raw HTML from LLM), `.env`-configured LLM provider (`LLM_BASE_URL`, `LLM_API_KEY`, `LLM_MODEL`).

## Working rules

- Update `helpbubble-mvp-v1.notes.md` and `helpbubble-mvp-v1.stages.md` after every mission completes.
- Run `php artisan test` and `npm run build` after integration and verify `public/widget.js` gzipped size `< 15360` bytes.
