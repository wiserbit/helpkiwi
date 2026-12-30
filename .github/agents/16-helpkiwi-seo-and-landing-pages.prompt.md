# Agent: 16-helpkiwi-seo-and-landing-pages — prompt

## Context

Target repo: `/Users/wiserbit/Code/HelpKiwi`.
PHP 8.5.13 & Node v26.8.1 are at `/opt/homebrew/bin`. Always prefix bash commands with `export PATH="/opt/homebrew/bin:/usr/local/bin:$PATH"` if needed.

Read:
- `/Users/wiserbit/Code/HelpKiwi/.github/agents/16-helpkiwi-seo-and-landing-pages.instructions.md`
- `/Users/wiserbit/Code/HelpKiwi/app/Http/Controllers/PublicSiteController.php`
- `/Users/wiserbit/Code/HelpKiwi/routes/web.php`
- `/Users/wiserbit/Code/HelpKiwi/resources/views/layouts/public.blade.php`
- `/Users/wiserbit/Code/HelpKiwi/resources/views/app.blade.php`
- `/Users/wiserbit/Code/HelpKiwi/resources/views/public/home.blade.php`
- `/Users/wiserbit/Code/HelpKiwi/resources/views/public/pricing.blade.php`
- `/Users/wiserbit/Code/HelpKiwi/resources/widget/widget.js`
- `/Users/wiserbit/Code/HelpKiwi/tests/Feature/PublicSiteTest.php`

CRITICAL:
- NEVER claim unshipped features (no real-time human live chat, no fake ratings/reviews, no official native WordPress/Shopify plugin claims).
- Keep `public/widget.js` strictly `< 15,360` bytes gzipped and zero `innerHTML`.
- Keep Light/Dark + 6 color theme support crisp on every public Blade view.

## Goal

Deliver HTMLSpace-grade Technical SEO, upgraded `/` Homepage copy & JSON-LD structured data, and 4 high-intent Phase 1 Blade landing pages (`/chat-widget`, `/wordpress`, `/shopify`, `/html`) with full automated SEO test coverage.

## Scope

1. **Technical SEO Foundation:**
   - Create `config/seo.php` with brand name, slogan (`Smarter support. Happier customers.`), default OG image (`/og-image.svg`), and per-page metadata defaults.
   - Create a clean branded `public/og-image.svg` (1200×630 crisp SVG card featuring the Kiwi mark, HelpKiwi wordmark, and tagline).
   - Upgrade `resources/views/layouts/public.blade.php`:
     - Build canonical & `og:url` from `rtrim(config('app.url'), '/')` + clean path (stripping query params and ignoring raw `Host` headers).
     - Add `og:site_name`, `og:image`, `twitter:card` (`summary_large_image`), `twitter:title`, `twitter:description`, `twitter:image`.
     - Add `@stack('structured_data')` for JSON-LD scripts.
     - Add clean internal footer links to `/chat-widget`, `/wordpress`, `/shopify`, `/html`.
   - Add `<meta name="robots" content="noindex, nofollow">` to `resources/views/app.blade.php`.
   - Update `resources/widget/widget.js` `"Powered by HelpKiwi"` badge link to use `rel="nofollow noopener noreferrer"`.
   - Update `PublicSiteController::robots()` to disallow `/author/`, `/admin/`, `/dashboard`, `/login`, `/register`, `/api/`.
2. **Upgraded Homepage (`resources/views/public/home.blade.php`) & Pricing JSON-LD:**
   - Title: `Free AI Chatbot & Chat Widget for Websites | HelpKiwi`
   - Meta description: `Add an AI chatbot to your website with one line of code. Answer questions from your pages and FAQs, capture leads, and send unanswered questions to your team by email.`
   - Single `<h1>`: `Add an AI chatbot to your website` (with brand tagline `Smarter support. Happier customers.`).
   - Keep the 10-Second Live URL Demo above the fold with clear preview scope note (`Previews up to 5 public pages — no signup required`).
   - Showcase real shipped features (crawling + URL/CSS exclusions, custom URLs/files/Q&A, clickable source citations, 1-Click Teach, pre-chat lead capture, 👍/👎 ratings, business hours, RTL/multilingual, 1-line Shadow DOM embed) + visible HTML FAQ + valid `Organization`, `WebSite`, and `FAQPage` JSON-LD.
   - Add `SoftwareApplication` JSON-LD (using real `config('helpkiwi.plans')` prices, zero fake ratings) to `/pricing` and `/chat-widget`.
3. **Phase 1 Landing Pages (Blade, Light/Dark + `--color-primary`, internal links, sitemap):**
   - `GET /chat-widget` (`public.chat-widget` -> `resources/views/public/chat-widget.blade.php`)
   - `GET /wordpress` (`public.platforms.wordpress` -> `resources/views/public/platforms/wordpress.blade.php`)
   - `GET /shopify` (`public.platforms.shopify` -> `resources/views/public/platforms/shopify.blade.php`)
   - `GET /html` (`public.platforms.html` -> `resources/views/public/platforms/html.blade.php`)
   - Include all 4 routes in `PublicSiteController::sitemap()`.
4. **Tests & Verification:**
   - Create `tests/Feature/PublicSeoTest.php` checking all public routes (`200`, unique `<title>`, `<meta name="description">`, single `<h1>`, clean canonical stripped of `?utm_source=test&ref=123`, valid JSON-LD parsing), `/sitemap.xml` 1:1 parity, `/robots.txt`, `app.blade.php` `noindex` on `/login`, and real `404` on unknown routes.
   - Run `npm run build`, `php artisan test`, and `node --test tests/js/widget.test.mjs`, and verify `public/widget.js` `< 15,360` bytes gzipped.
   - Update `16-helpkiwi-seo-and-landing-pages.{stages,notes}.md`.

## Acceptance checks

1. `npm run build` succeeds and `public/widget.js` < 15,360 bytes gzipped.
2. `php artisan test` (including `PublicSeoTest`) and `node --test tests/js/widget.test.mjs` pass 100%.
