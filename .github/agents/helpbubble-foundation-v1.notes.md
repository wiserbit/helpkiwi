# Agent: helpbubble-foundation-v1 — notes

## Context

Mission 1 of HelpBubble AI MVP. Sets up the entire Laravel 12 + Inertia Vue 3 + Tailwind foundation so Missions 2, 3, and 4 can build cleanly on top of a verified schema and auth/site layer.

## Decisions

- Use SQLite (`database/database.sqlite`) as default `.env` DB for frictionless local first-run and PHPUnit testing.
- Configure `config/helpbubble.php` for plans (`free`, `starter`, `pro`), LLM defaults (`LLM_BASE_URL`, `LLM_API_KEY`, `LLM_MODEL`, `LLM_PROMPT_CACHING`), and crawler limits.
- Normalize `allowed_domains` entries to lowercase hostnames (stripping scheme/path/trailing dots) and auto-populate from `primary_url` on site creation.

## TODO

- [x] Scaffold project while preserving `PLAN.md` and `.github/agents/`.
- [x] Create migrations, models, and `PlanQuotaService`.
- [x] Implement `/author/sites` CRUD + `SitePolicy` + tests.

## Completed Artifacts

- **Config & Env:** `config/helpbubble.php`, `.env.example`, `.env`, `.gitignore` (ignores `.env`, `/database/database.sqlite`, `/vendor`, `/node_modules`).
- **Migrations:**
  - `2026_01_01_000001_add_plan_and_billing_columns_to_users_table.php`
  - `2026_01_01_000002_create_sites_table.php`
  - `2026_01_01_000003_create_knowledge_pages_table.php`
  - `2026_01_01_000004_create_knowledge_snippets_table.php`
  - `2026_01_01_000005_create_conversations_table.php`
  - `2026_01_01_000006_create_messages_table.php`
  - `2026_01_01_000007_create_leads_table.php`
  - `2026_01_01_000008_create_usage_monthly_table.php`
- **Models & Factories:** `User` (+ `HasApiTokens`, `sites()`, `planKey()`), `Site` (+ `generateSiteKey()`, `normalizeDomain()`, `normalizeDomains()`, `defaultWidgetSettings()`), `KnowledgePage`, `KnowledgeSnippet`, `Conversation`, `Message`, `Lead`, `UsageMonthly` with matching factories in `database/factories/`.
- **Services & Policies:** `App\Services\PlanQuotaService`, `App\Policies\SitePolicy`.
- **Controllers & Routes:** `App\Http\Controllers\Author\DashboardController`, `App\Http\Controllers\Author\SiteController`, updated `ProfileController`, `/dashboard` -> `/author/dashboard` redirect, and `/author/*` (`author.dashboard`, `author.sites.*`, `author.profile.*`) routes in `routes/web.php`.
- **Vue Pages:** `resources/js/Pages/Author/Dashboard.vue`, `Author/Sites/Index.vue`, `Author/Sites/Show.vue`, and updated `AuthenticatedLayout.vue` & Profile partials.
- **Tests:** `tests/Feature/Author/SiteManagementTest.php`, `tests/Feature/PlanQuotaServiceTest.php`, and updated `tests/Feature/ProfileTest.php`.

## Verification Evidence

- `php artisan migrate:fresh --seed`: PASSED (all 11 migrations + `DatabaseSeeder` succeeded on SQLite).
- `npm run build`: PASSED (`vite v7.3.8`, 1123 modules transformed, built in 1.70s).
- `php artisan test`: PASSED (`Tests: 37 passed (147 assertions)`, Duration: 1.54s).
