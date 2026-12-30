# Agent: 15-helpkiwi-admin-cost-monitoring — notes

## Context

Phase C upgrade for HelpKiwi: Admin AI Cost & Profitability Monitoring (`/admin/costs`) powered by our existing `usage_monthly` (`prompt_tokens`, `completion_tokens`, `ai_replies`) and editable per-1M-token pricing in `/admin/ai-settings`.

## Decisions

- Compute spend directly from `usage_monthly` aggregates (no heavy full-table scans over `messages`), keeping `/admin/costs` fast even at tens of thousands of conversations.
- Added `input_cost_per_1m` (`decimal(8,4) nullable`, default `0.25`) and `output_cost_per_1m` (`decimal(8,4) nullable`, default `0.75`) to `ai_settings` with `LLM_INPUT_COST_PER_1M` / `LLM_OUTPUT_COST_PER_1M` config fallbacks in `config/helpkiwi.php` and `AiSettingsService::resolved()`.
- Profitability thresholds in `CostMonitoringService::marginStatus()`: `unprofitable` when `net_margin < 0`, `watch` when positive margin is `< 50%` of plan revenue, and `healthy` otherwise.
- Used `ComboSelect.vue` for month switching and `HelpPopover.vue` (`[?]`) for profitability status & token pricing tooltips; zero native `<select>` tags in `resources/js/`.

## Verification

- `php artisan migrate`: ran `2026_01_01_000017_add_token_cost_columns_to_ai_settings_table` cleanly; local SQLite verified intact (`14` sites, `3,364` conversations).
- `npm run build`: succeeded; `public/widget.js` gzipped = `10,187` bytes (`< 15,360`).
- `php artisan test`: `146 passed (1267 assertions)` including `Tests\Unit\CostMonitoringServiceTest` and `Tests\Feature\Admin\CostMonitoringTest`.
- `node --test tests/js/widget.test.mjs`: `6 passed`.

## TODO

- [x] Stages 15A–15D completed and verified.
