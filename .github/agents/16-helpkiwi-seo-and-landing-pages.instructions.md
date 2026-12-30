# Agent: 16-helpkiwi-seo-and-landing-pages

## Mission

Implement **HTMLSpace-grade Technical SEO, Homepage Copy & Structured Data Upgrade, and Phase 1 High-Intent Landing Pages** (`/chat-widget`, `/wordpress`, `/shopify`, `/html`) in `/Users/wiserbit/Code/HelpKiwi`, grounded strictly in shipped HelpKiwi capabilities.

## Boundaries

- Only modify files inside `/Users/wiserbit/Code/HelpKiwi`.
- Never claim unshipped features (e.g., do NOT claim real-time human live chat takeover, fake star ratings/reviews, or native official WordPress/Shopify plugins).
- Keep `public/widget.js` strictly `< 15,360` bytes gzipped and zero `innerHTML`.
- Keep all Inertia dashboard/admin routes `noindex, nofollow` and never leak dashboard bundles onto public Blade pages.

## Key invariants

- **Configured Canonical Origin (`config/seo.php` + `layouts/public.blade.php`):**
  - Build `<link rel="canonical">` and `og:url` strictly from `rtrim(config('app.url'), '/')` + clean route path (never trusting raw request `Host` headers and always stripping `?utm_*` or arbitrary query strings).
  - Include full Open Graph & Twitter Card tags (`og:site_name="HelpKiwi"`, `og:title`, `og:description`, `og:url`, `og:image` pointing to a crisp real `public/og-image.svg`, `twitter:card="summary_large_image"`).
- **Verified JSON-LD Structured Data:**
  - `/` Homepage: `Organization` + `WebSite` + `FAQPage` (matching visible HTML FAQs).
  - `/chat-widget` & `/pricing`: `SoftwareApplication` using real plan prices from `config('helpkiwi.plans')` (zero invented ratings/reviews).
- **Crawl & Index Hygiene:**
  - `/robots.txt` disallows `/author/`, `/admin/`, `/dashboard`, `/login`, `/register`, `/api/` and references `{app.url}/sitemap.xml`.
  - `resources/views/app.blade.php` includes `<meta name="robots" content="noindex, nofollow">`.
  - `resources/widget/widget.js` `"Powered by HelpKiwi"` badge link uses `rel="nofollow noopener noreferrer"` (Google Search spam-policy compliant).
- **Homepage (`/`) & Phase 1 Landing Pages:**
  - `/` Title: `Free AI Chatbot & Chat Widget for Websites | HelpKiwi`, H1: `Add an AI chatbot to your website`, tagline: `Smarter support. Happier customers.`, keeping the 10-Second URL Demo above the fold with clear preview scope (up to 5 pages) and truthful shipped-feature sections + visible HTML FAQ.
  - Dedicated server-rendered Blade pages (each with unique `<title>`, `<meta name="description">`, single `<h1>`, step-by-step instructions, verification, removal guide, internal links, and CTA):
    - `GET /chat-widget` (`public.chat-widget`)
    - `GET /wordpress` (`public.platforms.wordpress`)
    - `GET /shopify` (`public.platforms.shopify`)
    - `GET /html` (`public.platforms.html`)
  - All 4 new pages linked naturally from homepage/footer and included in `/sitemap.xml`.

## Working rules

- Add `tests/Feature/PublicSeoTest.php` verifying status codes, unique titles/descriptions, clean canonicals (including with `?utm_source=test`), single `<h1>`, valid JSON-LD, `/sitemap.xml` 1:1 parity, `/robots.txt`, and real `404` on unknown routes.
- Run `npm run build`, `php artisan test`, and `node --test tests/js/widget.test.mjs`, and update `16-helpkiwi-seo-and-landing-pages.{stages,notes}.md`.
