# Agent: 12-helpkiwi-rebrand-and-directory

## Mission

Rebrand **HelpBubble AI** (`helpbubbleai.com`) to **HelpKiwi** (`helpkiwi.com`) across the entire codebase, Markdown docs, brand assets, widget, config, tests, and rename the project directory from `/Users/wiserbit/Code/HelpBubble` to `/Users/wiserbit/Code/HelpKiwi`.

## Boundaries

- Rename `/Users/wiserbit/Code/HelpBubble` -> `/Users/wiserbit/Code/HelpKiwi` cleanly (preserving Git history, SQLite data, `.env`, and `.github/agents/`).
- Keep existing `hb_` site keys working alongside new `hk_` site keys so already-seeded/embedded test sites do not break.
- Keep `public/widget.js` strictly `< 15,360` bytes gzipped and zero native `<select>` tags in `resources/js/`.
- Do NOT push to GitHub or deploy to GCP.

## Key invariants

- **Directory & Brand:**
  - Repo path: `/Users/wiserbit/Code/HelpKiwi`
  - Brand name: **HelpKiwi** (`https://helpkiwi.com`)
  - Demo/Admin account: `demo@helpkiwi.com` (password: `password`, `is_admin = true`); update existing local SQLite `demo@helpbubbleai.com` user email -> `demo@helpkiwi.com` without wiping crawled sites/conversations!
  - Site key prefix: `Site::generateSiteKey()` generates `hk_<24 chars>` (existing `hb_` keys remain valid in DB and API routes).
- **Config & Env:**
  - Rename `config/helpbubble.php` -> `config/helpkiwi.php` and update all `config('helpbubble...')` calls across `app/`, `database/`, `routes/`, `tests/`.
  - Update `.env` and `.env.example` (`APP_NAME="HelpKiwi"`, `CRAWLER_USER_AGENT="HelpKiwiBot/1.0 (+https://helpkiwi.com/bot)"`, `MAIL_FROM_ADDRESS="hello@helpkiwi.com"`, `APP_URL=http://localhost:8098`).
- **Custom SVG Logo & Favicon:**
  - Create a crisp, minimalist geometric **Kiwi SVG** brand icon (`resources/views/components/brand-icon.blade.php`, `resources/js/Components/BrandLogo.vue`, and `public/favicon.svg`) used across public Blade pages, `AuthenticatedLayout.vue`, `AdminLayout.vue`, `GuestLayout.vue`, and emails.
- **Widget (`resources/widget/widget.js`):**
  - Expose `window.HelpKiwi` (with `window.HelpBubble` kept as a backward-compatible alias!).
  - Viral Free-plan badge: `"Powered by HelpKiwi"` linking to `https://helpkiwi.com`.
  - Session storage key prefix `hk_session_` / `hk_visitor_`.
- **Docs & Markdown:**
  - Update `PLAN.md`, `README.md`, public Blade views (`/`, `/pricing`, `/docs`, `/help`, `/terms`, `/privacy`, `/contact`), email templates, and `.github/agents/` references from HelpBubble AI -> HelpKiwi (`helpkiwi.com`).

## Working rules

- Run `npm run build`, `php artisan test`, and `node --test tests/js/widget.test.mjs` inside `/Users/wiserbit/Code/HelpKiwi` and verify 100% pass.
- Update `12-helpkiwi-rebrand-and-directory.{stages,notes}.md` with exact verification results.
