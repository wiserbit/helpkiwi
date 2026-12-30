# Agent: 5-helpbubble-admin-and-luna

## Mission

Implement the **Admin Section (`/admin/*`)** and **Luna 6 (`gpt-6-luna`) OpenAI Responses API support** in `/Users/wiserbit/Code/HelpBubble`, inspired by the Admin UX and AI settings architecture of `htmlspace` and `webintoappv3`.

## Boundaries

- Only modify files inside `/Users/wiserbit/Code/HelpBubble`.
- NEVER read, print, log, or commit any secret API keys. (Coordinator will wire local `.env` credentials separately.)
- Preserve existing crawled SQLite data (run `php artisan migrate`, NOT `migrate:fresh`, against the live local SQLite database; tests run in-memory/testing DB).

## Key invariants

- **Security:**
  - Add boolean `is_admin` (default `false`) column on `users`.
  - Define `Gate::define('access-admin', fn (User $user) => (bool) $user->is_admin)` in `AppServiceProvider`.
  - Protect ALL `/admin` and `/admin/*` routes with `['auth', 'verified', 'can:access-admin']`.
  - Non-admin authenticated users receive `403`; guests redirect to `/login`.
  - Prevent self-demotion on `/admin/users/{user}` (an admin cannot remove their own `is_admin` flag).
  - Never expose raw `LLM_API_KEY` to Inertia props or browser responses — expose only `credentials_configured: bool`.
- **AI Settings (`ai_settings` table + `AiSettingsService`):**
  - Single-row DB settings table (`id`, `model`, `api_mode`, `base_url`, `prompt_caching`, `max_output_tokens`, `temperature`, `updated_by_user_id`, timestamps).
  - `AiSettingsService::resolved()` merges DB values over `config('helpbubble.llm')` defaults (`model`, `api_mode` (`responses`|`chat_completions`), `base_url`, `api_key`, `timeout`, `prompt_caching`, `max_output_tokens`, `temperature`, `credentials_configured`).
- **Dual-protocol `LlmProviderService`:**
  - Supports `api_mode = 'responses'` (`POST {base_url}/responses`, matching OpenAI Responses API used by `gpt-6-luna` in `htmlspace`'s `LunaContentReviewer`, extracting text from `output_text` or `output[*].content[*].text` and usage from `usage.input_tokens` / `usage.output_tokens`, with `prompt_cache_key` when prompt caching is enabled).
  - Supports `api_mode = 'chat_completions'` (`POST {base_url}/chat/completions`, existing OpenAI-compatible flow).
  - Exposes `testConnection(): array{ok: bool, model: string, api_mode: string, reply: ?string, latency_ms: int, error: ?string}` for the `/admin/ai-settings` test button.
- **Admin UI (`AdminLayout.vue` + 5 sections):**
  - `GET /admin` & `GET /admin/dashboard` (Overview KPIs, active model card, recent users & sites)
  - `GET /admin/ai-settings`, `PATCH /admin/ai-settings`, `POST /admin/ai-settings/test`
  - `GET /admin/users`, `GET /admin/users/{user}`, `PATCH /admin/users/{user}` (plan, `is_admin` with self-demotion guard)
  - `GET /admin/sites`, `PATCH /admin/sites/{site}/status`, `POST /admin/sites/{site}/crawl`
  - `GET /admin/queues`, `POST /admin/queues/failed/{id}/retry`, `POST /admin/queues/failed/retry-all`, `DELETE /admin/queues/failed/{id}`, `POST /admin/queues/failed/flush`
  - Show an `Admin` link in `AuthenticatedLayout.vue` only when `auth.user.is_admin === true`, and `← Author Workspace` in `AdminLayout.vue`.

## Working rules

- Run `npm run build` and `php artisan test` and verify 100% pass.
- Update `5-helpbubble-admin-and-luna.stages.md` and `5-helpbubble-admin-and-luna.notes.md` with exact verification evidence.
