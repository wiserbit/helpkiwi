# Agent: 15-helpkiwi-admin-cost-monitoring

## Mission

Implement **Admin AI Cost & Profitability Monitoring (`/admin/costs`)** and configurable per-1M-token pricing in `/admin/ai-settings` for `/Users/wiserbit/Code/HelpKiwi`, giving admins real-time visibility into estimated AI spend vs. plan revenue (gross margin) per user and per site.

## Boundaries

- Only modify files inside `/Users/wiserbit/Code/HelpKiwi`.
- Run `php artisan migrate` (NOT `migrate:fresh`!) against local SQLite.
- All `/admin/*` routes MUST remain strictly protected by `['auth', 'verified', 'can:access-admin']`.
- Use `ComboSelect.vue` and `HelpPopover.vue` (`[?]`), ZERO native `<select>` tags, full Light/Dark mode + `--color-primary` theme accents.

## Key invariants

- **Pricing Config (`ai_settings` columns + `config/helpkiwi.php`):**
  - Add `input_cost_per_1m` (`decimal(8,4) nullable`, default `0.25`) and `output_cost_per_1m` (`decimal(8,4) nullable`, default `0.75`) to `ai_settings` (with `.env`/config fallbacks in `AiSettingsService`).
- **Cost & Margin Service (`App\Services\Admin\CostMonitoringService`):**
  - Computes monthly metrics for a selectable `year_month` (default current month `YYYY-MM`):
    - Total `ai_replies`, `prompt_tokens`, `completion_tokens`, `estimated_ai_cost_usd`, `estimated_mrr_usd` (from active user plans), `gross_margin_usd`, `gross_margin_percent`.
    - Per-user breakdown (`user`, `plan`, `plan_revenue_usd`, `sites_count`, `ai_replies`, `prompt_tokens`, `completion_tokens`, `estimated_cost_usd`, `net_margin_usd`, `margin_status`: `'healthy' | 'watch' | 'unprofitable'`).
    - Top sites by AI spend (`site`, `owner`, `ai_replies`, `tokens`, `estimated_cost_usd`).
- **Admin UI:**
  - Add `Costs` nav item in `AdminLayout.vue` -> `GET /admin/costs` (`admin.costs.index`, `Admin/Costs/Index.vue`).
  - Include a Month `ComboSelect` switcher, 4 KPI cards (Monthly AI Spend, Estimated MRR, Gross Margin %, Avg Cost / 1K Replies), Per-Account Profitability Table (with status badges & search), and Top Sites by Token Spend.
  - Add a compact Monthly AI Spend & Margin KPI card to `Admin/Dashboard.vue` and input/output token pricing fields (with `[?]` `HelpPopover` tooltips) to `Admin/AiSettings.vue`.

## Working rules

- Run `php artisan migrate`, `npm run build`, `php artisan test`, and `node --test tests/js/widget.test.mjs`.
- Update `15-helpkiwi-admin-cost-monitoring.{stages,notes}.md`.
