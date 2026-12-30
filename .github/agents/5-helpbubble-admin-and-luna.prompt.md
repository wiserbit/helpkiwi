# Agent: 5-helpbubble-admin-and-luna — prompt

## Context

Target repo: `/Users/wiserbit/Code/HelpBubble`.
PHP 8.5.13 & Node v26.8.1 are at `/opt/homebrew/bin`. Always prefix bash commands with `export PATH="/opt/homebrew/bin:/usr/local/bin:$PATH"` if needed.
Read:
- `/Users/wiserbit/Code/HelpBubble/.github/agents/5-helpbubble-admin-and-luna.instructions.md`
- `/Users/wiserbit/Code/HelpBubble/config/helpbubble.php`
- `/Users/wiserbit/Code/HelpBubble/app/Services/LlmProviderService.php`
- `/Users/wiserbit/Code/HelpBubble/app/Http/Middleware/HandleInertiaRequests.php`
- `/Users/wiserbit/Code/HelpBubble/resources/js/Layouts/AuthenticatedLayout.vue`

For exact Responses API payload conventions used by `gpt-6-luna`, you may inspect `/Users/wiserbit/Code/htmlspace/htmlspace.com/app/Services/Moderation/LunaContentReviewer.php` (read-only! NEVER read `.env` in `htmlspace.com`).

## Goal

Build the server-gated `/admin` section (Overview, AI Model Settings, Users, Sites, Queues) modeled on `htmlspace`/`webintoappv3`, and upgrade `LlmProviderService` to support live DB-configurable AI models including **Luna 6 (`gpt-6-luna`)** via OpenAI's `/v1/responses` API.

## Scope

1. **Migrations & Models:**
   - Migration adding `is_admin` (boolean, default `false`, indexed) to `users`; add `'is_admin' => 'boolean'` cast & fillable on `User`.
   - Migration creating `ai_settings` (`id`, `model` nullable, `api_mode` nullable, `base_url` nullable, `prompt_caching` nullable boolean, `max_output_tokens` nullable integer, `temperature` nullable decimal(3,2), `updated_by_user_id` nullable foreignId, timestamps).
   - `App\Models\AiSetting` and `App\Services\AiSettingsService` (DB override -> `config('helpbubble.llm')` fallback, preset model catalog including `gpt-6-luna`, `gpt-5.4-mini`, `gpt-4o-mini`, `gpt-4.1-mini`).
   - Update `config/helpbubble.php` `llm` section to include `api_mode` (`env('LLM_API_MODE', 'responses')`), `max_output_tokens` (`(int) env('LLM_MAX_OUTPUT_TOKENS', 800)`), and `temperature` (`env('LLM_TEMPERATURE', 0.2)`), and update `.env.example` (never touch secrets in `.env`).
   - Update `DatabaseSeeder` so `demo@helpbubbleai.com` has `is_admin = true`.
2. **Authorization & Shared Props:**
   - Define `Gate::define('access-admin', fn (User $user) => (bool) $user->is_admin)` in `AppServiceProvider`.
   - Share `is_admin` on `auth.user` in `HandleInertiaRequests`.
3. **Dual-Protocol `LlmProviderService`:**
   - Inject/read `AiSettingsService::resolved()` so changing the model in `/admin/ai-settings` immediately applies to widget chat, demo chat, and handoff summaries.
   - Implement `responses` mode (`POST {base_url}/responses` with `model`, `instructions`, `input` array of `{role, content}` messages, `max_output_tokens`, optional `prompt_cache_key`, parsing `output_text` or `output[*].content[*].text` + `usage.input_tokens` / `usage.output_tokens`).
   - Keep `chat_completions` mode (`POST {base_url}/chat/completions`) working cleanly.
   - Add `testConnection(): array` for the Admin AI Settings "Test Connection" button.
4. **Admin Routes & Controllers (`['auth', 'verified', 'can:access-admin']`, prefix `admin`, name `admin.`):**
   - `Admin\DashboardController` (`GET /admin` & `GET /admin/dashboard`)
   - `Admin\AiSettingsController` (`GET /admin/ai-settings`, `PATCH /admin/ai-settings`, `POST /admin/ai-settings/test`)
   - `Admin\UserController` (`GET /admin/users`, `GET /admin/users/{user}`, `PATCH /admin/users/{user}` with self-demotion protection)
   - `Admin\SiteController` (`GET /admin/sites`, `PATCH /admin/sites/{site}/status`, `POST /admin/sites/{site}/crawl`)
   - `Admin\QueueController` (`GET /admin/queues`, retry, retry-all, delete, flush failed jobs)
5. **Admin Vue 3 UI (`resources/js/Layouts/AdminLayout.vue` & `resources/js/Pages/Admin/*`):**
   - `AdminLayout.vue` (brand + `Admin` badge, nav: `Overview`, `Users`, `Sites`, `AI Model`, `Queues`, `← Author Workspace` button, user dropdown).
   - `Admin/Dashboard.vue`, `Admin/AiSettings.vue` (model presets + custom model input, API mode selector, base URL, prompt caching, max output tokens, `Credentials Configured` badge, live Test Connection button with result box), `Admin/Users/Index.vue`, `Admin/Users/Show.vue`, `Admin/Sites/Index.vue`, `Admin/Queues/Index.vue`.
   - Add conditional `Admin` button/link in `AuthenticatedLayout.vue` when `auth.user?.is_admin`.
6. **Tests & Verification:**
   - Add `tests/Feature/Admin/AdminSectionTest.php` covering 403 for non-admins, 200 for admins across all 5 sections, updating AI model settings & verifying `LlmProviderService` uses the saved model, self-demotion guard, user plan update, site status toggle, and queue actions.
   - Add Responses API (`gpt-6-luna`) tests in `tests/Feature/Api/WidgetApiTest.php` using `Http::fake()`.
   - Run `php artisan migrate` (NOT `migrate:fresh`!), `npm run build`, `php artisan test`, and `node --test tests/js/widget.test.mjs`.
   - Update `5-helpbubble-admin-and-luna.stages.md` and `5-helpbubble-admin-and-luna.notes.md`.

## Acceptance checks

1. `php artisan migrate` succeeds cleanly without wiping local SQLite data.
2. `npm run build` succeeds and `public/widget.js` stays `< 15,360` bytes gzipped.
3. `php artisan test` passes 100% including all new Admin & Responses API tests.
