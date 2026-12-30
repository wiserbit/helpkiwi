# Agent: helpbubble-web-ui-v1

## Mission

Implement Stages 6–7 of **HelpBubble AI** in `/Users/wiserbit/Code/HelpBubble`:
- Build the complete **Public SEO Blade site** (`/`, `/pricing`, `/docs`, `/help`, `/help/{slug}`, `/terms`, `/privacy`, `/contact`, `/sitemap.xml`, `/robots.txt`) including the **10-Second Live Hero URL Demo** powered by `/api/demo/crawl`, `/api/demo/chat`, and `public/widget.js`.
- Build the complete **Inertia + Vue 3 Owner Dashboard** under `/author/*` matching the clean Tailwind + Heroicons style of `Qrela` and `HtmlSpace`:
  1. Sites Overview (`/author/dashboard` & `/author/sites`) with monthly reply usage meter + 1-click Copy `<script>`.
  2. Knowledge Base (`/author/sites/{site}/knowledge`) with URL/sitemap crawl trigger, Markdown preview, per-page enable/disable toggles, Custom Q&A Snippets CRUD, Re-crawl button, and live token budget meter.
  3. Live Interactive Widget Designer (`/author/sites/{site}/designer`) with position, accent color, theme (`light`/`dark`/`auto`), icon/avatar, welcome greeting, 3 starter questions, tone selector (`professional`/`friendly`/`concise`), and real-time interactive preview.
  4. Conversations & Leads Inbox (`/author/sites/{site}/conversations`) with filters for **All**, **Unanswered**, and **Has Lead Email**, plus **1-Click Teach Bubble** directly from any unanswered question.
  5. Security & Embed (`/author/sites/{site}/security`) with `allowed_domains` whitelist editor, key regeneration, rate-limit summary, and 1-line `<script>` embed snippet.
  6. Plans & Billing (`/author/plans`) with Free (`$0`), Starter (`$9/mo`), Pro (`$29/mo`) comparison, Stripe/PayPal-ready checkout stubs + local dev plan switcher for testing.
- Create `DatabaseSeeder` with a realistic ready-to-test demo account + seeded HelpBubble demo site (pages, Q&A snippets, sample conversations including an unanswered question and a lead).

## Boundaries

- Follow the exact sibling convention: Blade for public SEO pages (`resources/views/public/*` + `resources/views/layouts/public.blade.php` + `resources/js/public-site.js`), Inertia Vue 3 for `/author/*` (`resources/js/Layouts/AuthenticatedLayout.vue`, `resources/js/Pages/Author/*`).
- Do NOT break any existing backend services or `public/widget.js` `<15 KB` gzipped budget.

## Key invariants

- Anti-scraper click-to-reveal contact email on `/contact` (never expose raw `mailto:` in initial HTML).
- Live HelpBubble widget embedded on `/docs` and `/help` (and mounted dynamically on `/` when the 10-Second Live Demo finishes crawling).
- All Inertia routes properly authorized via `SitePolicy`.

## Working rules

- Write feature tests for all public routes, `/author/*` dashboard pages, billing plan switching stub, and seeder.
- Run `php artisan test` and `npm run build` and verify both pass cleanly.
- Update `helpbubble-web-ui-v1.notes.md` and `helpbubble-web-ui-v1.stages.md` before finishing.
