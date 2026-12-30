# Agent: 15-helpkiwi-admin-cost-monitoring — prompt

## Context

Target repo: `/Users/wiserbit/Code/HelpKiwi` (after Missions 12, 13, 14).
PHP 8.5.13 & Node v26.8.1 are at `/opt/homebrew/bin`. Always prefix bash commands with `export PATH="/opt/homebrew/bin:/usr/local/bin:$PATH"` if needed.
Read `.github/agents/15-helpkiwi-admin-cost-monitoring.instructions.md` first.

## Goal

Build **Admin AI Cost & Profitability Monitoring (`/admin/costs`)** and editable per-1M-token model pricing in `/admin/ai-settings`, showing estimated AI expenditure vs. plan revenue and gross margin per account and per site.

## Scope

1. **Migration & Config:** Add `input_cost_per_1m` & `output_cost_per_1m` to `ai_settings`, expose in `AiSettingsService::resolved()`, and validate in `Admin\AiSettingsController@update`.
2. **Service & Controller:**
   - Create `App\Services\Admin\CostMonitoringService` reading `usage_monthly` + `sites` + `users` + `config('helpkiwi.plans')` to compute monthly AI spend, MRR, gross margin, cost per 1K replies, per-user profitability (`healthy` / `watch` / `unprofitable`), and top sites by spend.
   - Create `App\Http\Controllers\Admin\CostController` (`GET /admin/costs`, named `admin.costs.index`).
3. **Admin UI (`ComboSelect` + `HelpPopover`, full dark mode):**
   - `resources/js/Pages/Admin/Costs/Index.vue` (Month `ComboSelect`, 4 KPI cards, per-account profitability table with search & status badges, top sites table).
   - Add `Costs` link to `AdminLayout.vue`.
   - Add compact Monthly AI Spend & Gross Margin KPI card to `Admin/Dashboard.vue`.
   - Add Input/Output Cost per 1M Tokens inputs (with `[?]` `HelpPopover` tooltips) to `Admin/AiSettings.vue`.
4. **Tests & Verification:**
   - Add unit tests for `CostMonitoringService` math and feature tests for `/admin/costs` (403 for non-admin, 200 + accurate numbers for admin).
   - Run `php artisan migrate`, `npm run build`, `php artisan test`, and `node --test tests/js/widget.test.mjs`; update `15-helpkiwi-admin-cost-monitoring.{stages,notes}.md`.

## Acceptance checks

1. `php artisan migrate` succeeds without wiping local SQLite data.
2. `npm run build` succeeds and `public/widget.js` < 15,360 bytes gzipped.
3. `php artisan test` and `node --test tests/js/widget.test.mjs` pass 100%.
