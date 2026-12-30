# Agent: 5-helpbubble-admin-and-luna — stages

## Current stage

- [x] Stage 5A — Migrations (`is_admin` on `users`, `ai_settings`), `AiSetting` model, `AiSettingsService`, `access-admin` Gate, and `HandleInertiaRequests` `is_admin` prop
- [x] Stage 5B — Upgrade `LlmProviderService` to read `AiSettingsService` and support OpenAI Responses API (`/v1/responses` for `gpt-6-luna`) + `/v1/chat/completions` + `testConnection()`
- [x] Stage 5C — Build `/admin` controllers & routes (`Dashboard`, `AiSettings`, `Users`, `Sites`, `Queues`)
- [x] Stage 5D — Build `AdminLayout.vue`, 6 Inertia Admin pages, and conditional `Admin` nav link in `AuthenticatedLayout.vue`
- [x] Stage 5E — Write `AdminSectionTest` + Responses API tests, run `npm run build` + `php artisan test`, and update mission notes/stages

## Acceptance checks

- [x] Non-admins get `403` on `/admin/*`; admins access all 5 sections cleanly
- [x] Updating main model in `/admin/ai-settings` immediately changes the model used by `LlmProviderService`
- [x] Both `responses` (`gpt-6-luna`) and `chat_completions` modes pass offline tests via `Http::fake()`
- [x] `npm run build` and `php artisan test` pass 100%

## Next

- [ ] Coordinator wires local `.env` Luna 6 key and runs live end-to-end chat verification
