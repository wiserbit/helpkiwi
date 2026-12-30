# Agent: helpbubble-web-ui-v1 — stages

## Current stage

- [x] Stage 6A — Build Public Blade layout, SEO pages (`/`, `/pricing`, `/docs`, `/help`, `/help/{slug}`, `/terms`, `/privacy`, `/contact`, `/sitemap.xml`, `/robots.txt`), and 10-Second Live Hero URL Demo
- [x] Stage 6B — Build Inertia Vue 3 `/author/*` shell (`AuthenticatedLayout.vue`) and Sites Overview (`/author/dashboard`, `/author/sites`)
- [x] Stage 6C — Build Knowledge Base, Live Interactive Widget Designer, Conversations & Leads Inbox (+ 1-Click Teach), and Security & Embed Vue pages
- [x] Stage 7A — Build Plans & Billing (`/author/plans`) with Stripe/PayPal-ready checkout/webhook stubs and local plan simulation
- [x] Stage 7B — Create realistic demo `DatabaseSeeder`, add full UI/route feature tests, and pass `php artisan test` + `npm run build`

## Acceptance checks

- [x] All public routes return `200 OK` with proper SEO meta tags
- [x] All `/author/*` Inertia pages render cleanly for authenticated users and enforce `SitePolicy`
- [x] `php artisan migrate:fresh --seed` succeeds cleanly
- [x] `php artisan test` and `npm run build` pass 100%

## Next

- Mission 4 (`helpbubble-web-ui-v1`) complete. Ready for final MVP review / deployment.
