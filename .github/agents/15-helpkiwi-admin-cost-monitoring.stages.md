# Agent: 15-helpkiwi-admin-cost-monitoring — stages

## Current stage

- [x] Stage 15A — Migration adding `input_cost_per_1m` & `output_cost_per_1m` to `ai_settings` + `AiSettingsService` & `config/helpkiwi.php` defaults
- [x] Stage 15B — Implement `App\Services\Admin\CostMonitoringService` and `Admin\CostController` (`GET /admin/costs`)
- [x] Stage 15C — Build `Admin/Costs/Index.vue`, add `Costs` link to `AdminLayout.vue`, add spend/margin summary to `Admin/Dashboard.vue`, and add pricing fields to `Admin/AiSettings.vue`
- [x] Stage 15D — Add unit & feature tests for cost/margin calculations & `/admin/costs` authorization; run full build & test suites

## Acceptance checks

- [x] `php artisan migrate` succeeds without wiping local SQLite data (`14` sites, `3,364` conversations intact)
- [x] Non-admins get `403` on `/admin/costs`; admins see accurate per-user & per-site spend/margin
- [x] `npm run build` (`public/widget.js` = 10,187 bytes gzipped), `php artisan test` (146 passed, 1,267 assertions), and `node --test tests/js/widget.test.mjs` (6 passed) pass 100%

## Next

- [x] Mission 15 complete.
