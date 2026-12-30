# Agent: 12-helpkiwi-rebrand-and-directory — stages

## Current stage

- [x] Stage 12A — Rename `/Users/wiserbit/Code/HelpBubble` -> `/Users/wiserbit/Code/HelpKiwi`, update `.env` & `.env.example` (preserving `LLM_API_KEY`)
- [x] Stage 12B — Rename `config/helpbubble.php` -> `config/helpkiwi.php`, update `hk_` site key generator, update backend PHP references, seeders, emails, and tests
- [x] Stage 12C — Create minimalist Kiwi SVG logo (`public/favicon.svg`, `resources/views/components/brand-icon.blade.php`, `resources/js/Components/BrandLogo.vue`), rebrand all public Blade views, Vue layouts/pages, `resources/widget/*` (`window.HelpKiwi` + `window.HelpBubble` alias, `hk_` sessionStorage prefix, `"Powered by HelpKiwi"` badge)
- [x] Stage 12D — Update `PLAN.md`, `README.md`, and `.github/agents/12-helpkiwi-rebrand-and-directory.{stages,notes}.md`; migrate local SQLite demo user email to `demo@helpkiwi.com` and rename Site 1 to `HelpKiwi Demo` (preserving all 14 sites & 3,364 conversations)
- [x] Stage 12E — Run `npm run build`, `php artisan config:clear`, `php artisan test`, and `node --test tests/js/widget.test.mjs`, verifying 100% pass and `public/widget.js` `< 15,360` bytes gzipped

## Acceptance checks

- [x] `/Users/wiserbit/Code/HelpKiwi` exists and `grep -rni "helpbubble" app/ config/ resources/views/ resources/js/ PLAN.md README.md` has zero unintended leftovers (only intentional `helpbubble_theme` fallback & `window.HelpBubble` alias)
- [x] `npm run build` succeeds and `public/widget.js` is `9,203` bytes gzipped (`34,216` bytes raw, `< 15,360` bytes)
- [x] Zero native `<select>` tags in `resources/js/`
- [x] `php artisan test` (122 passed, 1,015 assertions) and `node --test tests/js/widget.test.mjs` (6 passed, 0 failed) pass 100%
- [x] Local SQLite preserves all 14 sites & 3,364 conversations under `demo@helpkiwi.com`

## Next

- [x] Mission 12 complete — ready for coordinator review and next product phase.
