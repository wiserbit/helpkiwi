# Agent: 6-helpbubble-appearance-and-themes — stages

## Current stage

- [x] Stage 6A — Enable `darkMode: 'class'`, add 6 CSS theme palettes in `resources/css/app.css`, and add FOUC-free `<head>` init scripts in `app.blade.php` & `layouts/public.blade.php`
- [x] Stage 6B — Create `resources/js/Services/useDarkMode.js`, `resources/js/Pages/Profile/Partials/UpdateAppearanceSettingsForm.vue`, wire into `resources/js/app.js` & `Profile/Edit.vue`
- [x] Stage 6C — Add public site header Mode switcher (`System` / `Light` / `Dark`) in `layouts/public.blade.php` + `public-site.js` and dark-mode polish across public Blade views
- [x] Stage 6D — Wire `var(--color-primary)` accents & `dark:` classes across `AuthenticatedLayout.vue`, `AdminLayout.vue`, `SiteTabs.vue`, and dashboard/admin pages
- [x] Stage 6E — Add feature tests, run `npm run build` + `php artisan test` + widget test, and update notes/stages

## Acceptance checks

- [x] `npm run build` passes and `public/widget.js` remains `< 15,360` bytes gzipped (7,857 bytes gzipped)
- [x] `php artisan test` passes 100% (104 passed, 554 assertions)
- [x] Public homepage `/` renders the Appearance mode menu (`System` / `Light` / `Dark`)
- [x] `/author/settings` renders `Appearance Settings` (Mode + 6 Color Themes)

## Next

- [x] Mission 6 complete — all acceptance checks verified.
