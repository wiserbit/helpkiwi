# Agent: 6-helpbubble-appearance-and-themes

## Mission

Implement **Appearance Settings (Mode: System / Light / Dark + 6 Color Themes)** in `/Users/wiserbit/Code/HelpBubble`, matching the exact conventions of `qrela.com` (`http://localhost:8092/author/settings` and `http://localhost:8092/`):
- Public site header mode menu (`System` default, `Light`, `Dark`) synced with the dashboard via `localStorage` key `'theme'`.
- Dashboard `/author/settings` (`Profile/Edit.vue`) **Appearance Settings** section with Mode (`System` / `Light` / `Dark`) + 6 Color Themes (`primary`, `ocean`, `summer`, `purple`, `sunset`, `success`) persisted in `localStorage` (`helpbubble_theme`).

## Boundaries

- Only modify files inside `/Users/wiserbit/Code/HelpBubble`.
- Do NOT break `public/widget.js` (`< 15,360` bytes gzipped) or existing tests.
- Do NOT wipe local SQLite data.

## Key invariants

- `tailwind.config.js` MUST enable `darkMode: 'class'`.
- Both `resources/views/layouts/public.blade.php` and `resources/views/app.blade.php` MUST include a FOUC-free inline `<head>` script that applies `dark` (from `localStorage.getItem('theme') || 'system'`) and `theme-<id>` (from `localStorage.getItem('helpbubble_theme') || 'primary'`) before first paint.
- Public site header MUST include an accessible Appearance menu (`System` default, `Light`, `Dark`) that updates `localStorage.setItem('theme', ...)`, toggles `html.dark`, listens to `storage` & `prefers-color-scheme` changes, and stays 100% synced with the dashboard.
- Dashboard (`AuthenticatedLayout.vue`, `AdminLayout.vue`, `SiteTabs.vue`, `Profile/Edit.vue`, and primary buttons/active nav accents) MUST use `var(--color-primary)` / `var(--color-primary-soft)` / `var(--color-primary-text)` and clean `dark:` Tailwind classes so switching Mode or Color Theme immediately transforms the entire UI!

## Working rules

- Run `npm run build`, `php artisan test`, and `node --test tests/js/widget.test.mjs` and verify 100% pass.
- Update `6-helpbubble-appearance-and-themes.stages.md` and `6-helpbubble-appearance-and-themes.notes.md`.
