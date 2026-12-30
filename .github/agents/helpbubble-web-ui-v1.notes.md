# Agent: helpbubble-web-ui-v1 — notes

## Context

Mission 4 of HelpBubble AI MVP. Connects all backend services (Mission 1 & 2) and the Shadow DOM widget (Mission 3) into the complete public marketing/docs site and `/author/*` Owner Dashboard matching `Qrela` and `HtmlSpace` conventions.

## Decisions

- Use `resources/views/layouts/public.blade.php` + `resources/views/public/*.blade.php` + `resources/js/public-site.js` for all public pages so SEO is native server-rendered HTML.
- Use `resources/js/Layouts/AuthenticatedLayout.vue` with a clean left sidebar + top bar for `/author/*` (Dashboard, Sites, Plans, Settings) and site-level sub-navigation tabs (Overview, Knowledge Base, Widget Designer, Conversations & Leads, Security & Embed).
- Seed a default demo user (`demo@helpbubbleai.com` / `password`) with a pre-populated HelpBubble AI site so first-run testing works immediately.

## TODO

- [x] Build public Blade views + 10-Second Live URL Demo.
- [x] Build `/author/*` Inertia Vue 3 pages and controllers.
- [x] Build `/author/plans` billing scaffolding + `DatabaseSeeder` + feature tests.

## Completed Artifacts

- **Public SEO Blade Site:**
  - `app/Http/Controllers/PublicSiteController.php` (`/`, `/pricing`, `/plans` 301 -> `/pricing`, `/docs`, `/terms`, `/privacy`, `/contact`, `/sitemap.xml`, `/robots.txt`)
  - `app/Http/Controllers/HelpController.php` (`/help`, `/help/{slug}` with search, categories, and 5 rich guides)
  - `resources/views/layouts/public.blade.php`, `resources/views/public/{home,pricing,docs,terms,privacy,contact,sitemap}.blade.php`, `resources/views/public/help/{index,show}.blade.php`
  - `resources/js/public-site.js` (10-Second Live URL Demo calling `/api/demo/crawl` + mounting `/widget.js` via `window.HelpBubble.mount({ demoToken })`, anti-scraper click-to-reveal email with zero raw `mailto:` in initial HTML, copy buttons, mobile nav)
  - `vite.config.js` updated with `resources/css/app.css`, `resources/js/app.js`, and `resources/js/public-site.js`
- **Owner Dashboard (`/author/*`, Inertia + Vue 3 + Tailwind + `@heroicons/vue`):**
  - `resources/js/Layouts/AuthenticatedLayout.vue` (sidebar/topbar navigation + flash banner), `resources/js/Components/SiteTabs.vue`
  - Polished `Author/Dashboard.vue`, `Author/Sites/Index.vue`, `Author/Sites/Show.vue`
  - New `Author/Sites/Knowledge.vue` (`Author\KnowledgeBaseController@index`), `Author/Sites/Designer.vue` (`Author\SiteController@designer` with real `widget.js` preview mode), `Author/Sites/Conversations.vue` (`Author\ConversationController@index` + inline 1-Click Teach), `Author/Sites/Security.vue` (`Author\SiteController@security`), `Author/Plans.vue` (`Author\BillingController` + `/webhooks/stripe` & `/webhooks/paypal` placeholders + local-only plan switch)
  - Updated `Site::normalizeDomain()` to allow `127.0.0.1` alongside `localhost` for local testing.
- **Seeder & Tests:**
  - `database/seeders/DatabaseSeeder.php` seeding `demo@helpbubbleai.com` (`password`, verified), **HelpBubble AI Demo** site, 3 crawled pages, 3 Q&A snippets, 2 conversations (1 answered, 1 unanswered + Lead with 3-bullet AI summary), and current-month `usage_monthly`.
  - `tests/Feature/PublicSiteTest.php`, `tests/Feature/Author/DashboardPagesTest.php`, `tests/Feature/Author/BillingAndSeederTest.php`.

## Verification Evidence

- `npm run build`: PASSED (`vite v7.3.8`, 1128 modules + `public/widget.js`).
- `php artisan migrate:fresh --seed`: PASSED (11 migrations + `DatabaseSeeder`).
- `php artisan test`: PASSED (`Tests: 94 passed (473 assertions)`, Duration: 1.88s).
- `node --test tests/js/widget.test.mjs`: PASSED (`6/6`).
- `gzip -c public/widget.js | wc -c`: **7,857 bytes** (`< 15,360` bytes budget).
