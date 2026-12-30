# Agent: 16-helpkiwi-seo-and-landing-pages — stages

## Current stage

- [x] Stage 16A — Create `config/seo.php`, `public/og-image.svg`, upgrade `layouts/public.blade.php` (clean canonicals, OG/Twitter, JSON-LD slot), add `noindex, nofollow` on `app.blade.php`, and add `rel="nofollow noopener noreferrer"` on `widget.js` badge
- [x] Stage 16B — Upgrade `/` homepage copy, H1, truthful feature showcase, and visible HTML FAQ + `Organization`/`WebSite`/`FAQPage` JSON-LD
- [x] Stage 16C — Build Phase 1 SEO landing pages (`/chat-widget`, `/wordpress`, `/shopify`, `/html`), update `PublicSiteController`, `routes/web.php`, footer/internal links, `/sitemap.xml`, and `/robots.txt`
- [x] Stage 16D — Add `tests/Feature/PublicSeoTest.php`, run `npm run build`, `php artisan test`, `node --test tests/js/widget.test.mjs`, and update notes/stages

## Acceptance checks

- [x] Every public route returns `200`, unique `<title>`, `<meta name="description">`, single `<h1>`, and clean canonical even with `?utm_source=test`
- [x] `/sitemap.xml` lists every indexable public page (including `/chat-widget`, `/wordpress`, `/shopify`, `/html`) and every URL returns `200`
- [x] `npm run build`, `php artisan test`, and `node --test tests/js/widget.test.mjs` pass 100% (`public/widget.js` < 15,360 bytes gzipped)

## Next

- [x] Mission 16 complete and verified.
