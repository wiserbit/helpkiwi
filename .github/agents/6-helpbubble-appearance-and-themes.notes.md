# Agent: 6-helpbubble-appearance-and-themes — notes

## Context

Adds Qrela/HTMLSpace-style Appearance Settings (System/Light/Dark mode synced between public homepage & dashboard + 6 dashboard color theme palettes) to `/Users/wiserbit/Code/HelpBubble`.

## Decisions

- Use `localStorage` key `'theme'` (`'system'` | `'light'` | `'dark'`, default `'system'`) shared between public Blade site and Inertia Vue 3 dashboard so switching mode in either place syncs seamlessly.
- Use `localStorage` key `'helpbubble_theme'` (`'primary'` | `'ocean'` | `'summer'` | `'purple'` | `'sunset'` | `'success'`, default `'primary'`) with CSS variables `--color-primary`, `--color-primary-soft`, `--color-primary-border`, `--color-primary-text`.
- Added `/author/settings` (`author.settings`) route pointing to `ProfileController@edit` alongside `/author/profile` (`author.profile.edit`) for full backward compatibility.

## Completed

- [x] Enabled `darkMode: 'class'` in `tailwind.config.js` and added 6 theme palettes + `.dark.theme-*` high-contrast variants in `resources/css/app.css`.
- [x] Added FOUC-free inline `<head>` initialization scripts in both `resources/views/app.blade.php` and `resources/views/layouts/public.blade.php`.
- [x] Created `resources/js/Services/useDarkMode.js` and `resources/js/Pages/Profile/Partials/UpdateAppearanceSettingsForm.vue`, wired `initDarkMode()` in `resources/js/app.js`, and mounted Appearance Settings in `resources/js/Pages/Profile/Edit.vue`.
- [x] Added accessible Appearance dropdown (`System` / `Light` / `Dark`) in `resources/views/layouts/public.blade.php` + `resources/js/public-site.js` and dark-mode styling across all public Blade views.
- [x] Wired `var(--color-primary)` / `var(--color-primary-soft)` / `var(--color-primary-text)` accents and `dark:` classes across `AuthenticatedLayout.vue`, `AdminLayout.vue`, `GuestLayout.vue`, `SiteTabs.vue`, shared form/button/dropdown components, and dashboard/admin pages.
- [x] Added feature tests for `/` appearance switcher and `/author/settings`; verified `npm run build`, `public/widget.js` gzipped size (`7,857` bytes < `15,360` bytes), `php artisan test` (`104 passed`, `554 assertions`), and `node --test tests/js/widget.test.mjs` (`6 passed`).
