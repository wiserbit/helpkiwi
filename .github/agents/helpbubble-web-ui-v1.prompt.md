# Agent: helpbubble-web-ui-v1 — prompt

## Context

Target repo: `/Users/wiserbit/Code/HelpBubble`.
Missions 1, 2, and 3 are complete: Laravel 12 + Inertia Vue 3 + Tailwind foundation, full DB schema, SSRF-safe crawler + Markdown distiller, OpenAI-compatible LLM chat proxy, Origin/quota/rate-limit enforcement, email handoff, 1-Click Teach, 10-Second Demo API (`/api/demo/crawl`, `/api/demo/chat`), and standalone Shadow DOM `public/widget.js`.
Read `.github/agents/helpbubble-web-ui-v1.instructions.md` and the `*.notes.md` files from Missions 1–3 before making changes.

## Goal

Deliver the complete Public SEO Blade site (with 10-Second Live Hero URL Demo), the full Inertia Vue 3 `/author/*` Owner Dashboard, Plans & Billing scaffolding, realistic demo seeder, and passing end-to-end feature tests.

## Scope

1. **Public SEO Blade site (`PublicSiteController`, `HelpController`, `resources/views/layouts/public.blade.php`, `resources/views/public/*`, `resources/js/public-site.js`):**
   - `/` Homepage: Hero with working **10-Second Live URL Demo** (calls `/api/demo/crawl` and mounts live `public/widget.js` via `window.HelpBubble.mount({ demoToken })`), 3-step Paste URL -> Customize -> Add 1 `<script>` guide, differentiator cards, interactive widget preview, pricing teaser, FAQ.
   - `/pricing` (and `/plans` redirect or alias): Free `$0`, Starter `$9/mo`, Pro `$29/mo` comparison table + FAQ.
   - `/docs`: Copy-paste install guides (HTML, WordPress, Shopify, Wix, Vue/React), knowledge-base tips, `window.HelpBubble` JS API docs.
   - `/help` and `/help/{slug}`: Help center articles + search/categories.
   - `/terms`, `/privacy`, `/contact` (with anti-scraper click-to-reveal email), `/sitemap.xml`, `/robots.txt`.
2. **Owner Dashboard (`/author/*`, Inertia + Vue 3 + Tailwind + `@heroicons/vue`):**
   - Polished `AuthenticatedLayout.vue` (matching `Qrela` / `HtmlSpace` clean SaaS aesthetic).
   - `/author/dashboard` & `/author/sites`: Sites Overview, monthly reply usage meter, quick Copy `<script>` button, Create Site modal/page.
   - `/author/sites/{site}/knowledge`: URL/Sitemap crawl button + status, crawled pages list with Markdown preview modal & per-page enable/disable toggles, Custom Q&A Snippets CRUD, live token budget meter.
   - `/author/sites/{site}/designer`: Live Interactive Widget Designer (position, accent color, theme `light`/`dark`/`auto`, icon/avatar, welcome greeting, 3 starter questions, tone `professional`/`friendly`/`concise`) with live preview + Save.
   - `/author/sites/{site}/conversations`: Conversations & Leads Inbox with filters (`All`, `Unanswered`, `Has Lead Email`), message thread viewer, lead summary badge, and **1-Click Teach Bubble** form on unanswered questions.
   - `/author/sites/{site}/security`: `allowed_domains` whitelist editor, `hb_` key regenerate button, rate-limit info, and 1-line `<script>` embed snippet with copy button.
   - `/author/plans`: Plans & Billing view with Free/Starter/Pro cards, Stripe/PayPal-ready checkout endpoints (`BillingController`), and safe local-only plan switch for testing.
3. **Seeder & Tests:**
   - `DatabaseSeeder` seeding `demo@helpbubbleai.com` (`password`), a seeded HelpBubble AI site with sample pages, snippets, conversations (including an unanswered question & a lead), and monthly usage.
   - Feature tests verifying all public pages, `/author/*` dashboard Inertia responses, authorization, and billing routes.
4. Update `helpbubble-web-ui-v1.stages.md` and `helpbubble-web-ui-v1.notes.md`.

## Acceptance checks

1. `php artisan migrate:fresh --seed` succeeds cleanly.
2. `php artisan test` passes 100%.
3. `npm run build` succeeds and `gzip -c public/widget.js | wc -c` remains `< 15360` bytes.

## Deliverables

1. Public Blade site + `public-site.js` + `PublicSiteController` + `HelpController`.
2. Full `/author/*` Inertia Vue 3 Owner Dashboard + `BillingController`.
3. `DatabaseSeeder`, feature tests, and updated `helpbubble-web-ui-v1.{stages,notes}.md`.
