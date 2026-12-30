# Agent: 16-helpkiwi-seo-and-landing-pages — notes

## Context

Phase 1 SEO & Homepage implementation for **HelpKiwi** (`helpkiwi.com`) in `/Users/wiserbit/Code/HelpKiwi`, combining HTMLSpace's technical SEO discipline with `HELPKIWI_SEO_PLAN.md`.

## Decisions

- Launch truthfully as **Free AI Chatbot & Chat Widget for Websites** (matching shipped capabilities: AI answers, source citations, lead capture, email handoff, 1-Click Teach, ratings, business hours) and leave `/live-chat` and `/alternatives/*` unpublished until verified.
- Add `rel="nofollow noopener noreferrer"` to the Free-plan `"Powered by HelpKiwi"` badge link in `widget.js` to stay strictly compliant with Google Search spam policies.

## TODO

- [x] Implement `config/seo.php`, `public/og-image.svg`, upgraded `layouts/public.blade.php`, upgraded `/`, and `/chat-widget`, `/wordpress`, `/shopify`, `/html`.
- [x] Add `PublicSeoTest` and verify full build + tests.

## Verification (2026-12-28)

- `npm run build`: passed; `public/widget.js` is 38,587 B raw / **10,186 B gzipped** (< 15,360 B), zero `innerHTML`, `rel="nofollow noopener noreferrer"` present on badge link.
- `node --test tests/js/widget.test.mjs`: 6/6 passed.
- `php artisan test`: 153 passed (1,605 assertions), including all 6 `PublicSeoTest` cases.
