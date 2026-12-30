# Agent: 12-helpkiwi-rebrand-and-directory — prompt

## Context

Target repo: `/Users/wiserbit/Code/HelpKiwi` (after coordinator renames `/Users/wiserbit/Code/HelpBubble` -> `/Users/wiserbit/Code/HelpKiwi`).
PHP 8.5.13 & Node v26.8.1 are at `/opt/homebrew/bin`. Always prefix bash commands with `export PATH="/opt/homebrew/bin:/usr/local/bin:$PATH"` if needed.
Read `.github/agents/12-helpkiwi-rebrand-and-directory.instructions.md` first.

## Goal

Rebrand the entire project cleanly from **HelpBubble AI** (`helpbubbleai.com`) to **HelpKiwi** (`helpkiwi.com`), including minimalist Kiwi SVG brand mark & favicon, `config/helpkiwi.php`, `hk_` site keys, `window.HelpKiwi` widget API, all Blade/Vue UI copy, emails, tests, `PLAN.md`, and docs—while preserving all local SQLite data and keeping `public/widget.js` `< 15 KB` gzipped.

## Scope

1. Rename `config/helpbubble.php` -> `config/helpkiwi.php`; update all `config('helpbubble...')` references across `app/`, `database/`, `routes/`, `tests/`.
2. Update `.env.example` and `.env` (`APP_NAME="HelpKiwi"`, `CRAWLER_USER_AGENT="HelpKiwiBot/1.0 (+https://helpkiwi.com/bot)"`, `MAIL_FROM_ADDRESS="hello@helpkiwi.com"`).
3. Update `Site::generateSiteKey()` to generate `hk_` + 24 random lowercase alphanumeric chars (keeping existing `hb_` keys valid everywhere).
4. Create minimalist geometric Kiwi SVG icon (`public/favicon.svg`, `resources/views/components/brand-icon.blade.php`, `resources/js/Components/BrandLogo.vue`) and use it in `layouts/public.blade.php`, `app.blade.php`, `AuthenticatedLayout.vue`, `AdminLayout.vue`, `GuestLayout.vue`, and `emails/lead-handoff.blade.php`.
5. Rebrand all public Blade views (`/` homepage, `/pricing`, `/docs`, `/help`, `/terms`, `/privacy`, `/contact`), `resources/js/public-site.js`, all Vue pages/components, `resources/js/Services/useDarkMode.js` (`helpkiwi_theme` with fallback to `helpbubble_theme`), and `resources/widget/*` (`window.HelpKiwi` + `window.HelpBubble` alias, `"Powered by HelpKiwi"` badge linking to `https://helpkiwi.com`).
6. Update `DatabaseSeeder`, `DemoHeavyLoadSeeder`, and local SQLite `demo@helpbubbleai.com` -> `demo@helpkiwi.com` (and update demo site name/URL to HelpKiwi without wiping any existing sites or conversations!).
7. Update `PLAN.md`, `README.md`, and `.github/agents/12-helpkiwi-rebrand-and-directory.{stages,notes}.md`.
8. Run `npm run build`, `php artisan test`, and `node --test tests/js/widget.test.mjs`, verifying 100% pass and `public/widget.js` `< 15,360` bytes gzipped.

## Acceptance checks

1. `npm run build` succeeds and `public/widget.js` < 15,360 bytes gzipped.
2. `php artisan test` and `node --test tests/js/widget.test.mjs` pass 100%.
3. Zero unintended `HelpBubble` / `helpbubbleai.com` leftovers in app code, views, UI, or `PLAN.md`.
