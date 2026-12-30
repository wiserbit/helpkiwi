# Agent: 6-helpbubble-appearance-and-themes — prompt

## Context

Target repo: `/Users/wiserbit/Code/HelpBubble`.
PHP 8.5.13 & Node v26.8.1 are at `/opt/homebrew/bin`. Always prefix bash commands with `export PATH="/opt/homebrew/bin:/usr/local/bin:$PATH"` if needed.
Read:
- `/Users/wiserbit/Code/HelpBubble/.github/agents/6-helpbubble-appearance-and-themes.instructions.md`
- `/Users/wiserbit/Code/HelpBubble/tailwind.config.js`
- `/Users/wiserbit/Code/HelpBubble/resources/css/app.css`
- `/Users/wiserbit/Code/HelpBubble/resources/views/app.blade.php`
- `/Users/wiserbit/Code/HelpBubble/resources/views/layouts/public.blade.php`
- `/Users/wiserbit/Code/HelpBubble/resources/js/app.js`
- `/Users/wiserbit/Code/HelpBubble/resources/js/Pages/Profile/Edit.vue`
- `/Users/wiserbit/Code/HelpBubble/resources/js/Layouts/AuthenticatedLayout.vue`
- `/Users/wiserbit/Code/HelpBubble/resources/js/Layouts/AdminLayout.vue`

Reference (read-only):
- `/Users/wiserbit/Code/qrela/qrela.com/resources/js/Services/useDarkMode.js`
- `/Users/wiserbit/Code/qrela/qrela.com/resources/js/Pages/Profile/Partials/UpdateAppearanceSettingsForm.vue`
- `/Users/wiserbit/Code/qrela/qrela.com/resources/css/app.css`

## Goal

Implement Qrela-style **Appearance Settings** (`System` / `Light` / `Dark` mode synced between the public site & dashboard, plus 6 Color Theme palettes in `/author/settings`) across `/Users/wiserbit/Code/HelpBubble`.

## Scope

1. **Tailwind & CSS Tokens:**
   - Enable `darkMode: 'class'` in `tailwind.config.js`.
   - Add the 6 theme palettes (`.theme-primary`, `.theme-ocean`, `.theme-summer`, `.theme-purple`, `.theme-sunset`, `.theme-success` + `.dark.theme-*` high-contrast variants) defining `--color-primary`, `--color-primary-soft`, `--color-primary-border`, `--color-primary-text` in `resources/css/app.css`.
2. **FOUC-Free Initialization:**
   - Add an inline `<head>` script in BOTH `resources/views/app.blade.php` and `resources/views/layouts/public.blade.php` that reads `localStorage.getItem('theme') || 'system'` (toggling `html.dark`) and `localStorage.getItem('helpbubble_theme') || 'primary'` (applying `theme-*` class) immediately before first paint.
3. **Vue Service & Settings Form:**
   - Create `resources/js/Services/useDarkMode.js` (exports `getThemePreference`, `applyThemePreference`, `setThemePreference`, `getColorTheme`, `applyColorTheme`, `setColorTheme`, `initDarkMode`, supporting OS `prefers-color-scheme` live updates, cross-tab `storage` events, and same-tab custom events).
   - Call `initDarkMode()` in `resources/js/app.js`.
   - Create `resources/js/Pages/Profile/Partials/UpdateAppearanceSettingsForm.vue` matching Qrela's Appearance Settings UI (Mode radios: System / Light / Dark + 6 Color Theme cards with swatches and active pill, labeled for HelpBubble).
   - Mount `UpdateAppearanceSettingsForm` prominently in `resources/js/Pages/Profile/Edit.vue` (at `/author/settings`) with full `dark:` card styling.
4. **Public Site Mode Switcher (`System` default, synced with dashboard):**
   - Add a clean Appearance dropdown menu in `resources/views/layouts/public.blade.php` header (`System`, `Light`, `Dark` with active checkmark and icon) wired in `resources/js/public-site.js` using the exact same `localStorage` key `'theme'`.
   - Ensure `resources/views/layouts/public.blade.php` and `resources/views/public/*.blade.php` look crisp in both Light and Dark modes (`dark:bg-slate-950`, `dark:bg-slate-900`, `dark:text-slate-100`, `dark:border-slate-800`, etc.).
5. **Dashboard & Admin Theme/Dark Polish:**
   - Update `AuthenticatedLayout.vue`, `AdminLayout.vue`, `SiteTabs.vue`, `PrimaryButton.vue`, and key dashboard/admin pages (`Author/Dashboard.vue`, `Author/Sites/*.vue`, `Author/Plans.vue`, `Admin/*.vue`, `Profile/Edit.vue`, `GuestLayout.vue`) so primary accents use `var(--color-primary)` / `var(--color-primary-soft)` / `var(--color-primary-text)` and surfaces have clean `dark:` classes.
6. **Tests & Verification:**
   - Update/add feature test assertions verifying `/` contains the Appearance switcher (`data-appearance-menu` / `System` / `Light` / `Dark`) and `/author/settings` renders cleanly.
   - Run `npm run build`, `php artisan test`, and `node --test tests/js/widget.test.mjs`, and verify `public/widget.js` stays `< 15,360` bytes gzipped.
   - Update `6-helpbubble-appearance-and-themes.stages.md` and `6-helpbubble-appearance-and-themes.notes.md`.

## Acceptance checks

1. `npm run build` passes cleanly and `public/widget.js` < 15,360 bytes gzipped.
2. `php artisan test` passes 100%.
3. `node --test tests/js/widget.test.mjs` passes 100%.
