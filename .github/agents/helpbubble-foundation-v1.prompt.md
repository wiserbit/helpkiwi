# Agent: helpbubble-foundation-v1 — prompt

## Context

Target repo: `/Users/wiserbit/Code/HelpBubble` (currently contains `PLAN.md` and `.github/agents/`).
PHP 8.5.13 is at `/opt/homebrew/bin/php`, Node v26.8.1 & npm 11.19.0 are at `/opt/homebrew/bin`, and Composer 2.11.4 is available at `/tmp/composer.phar` (invoke via `php /tmp/composer.phar`).
Mirror the house stack from `/Users/wiserbit/Code/qrela/qrela.com` and `/Users/wiserbit/Code/htmlspace/htmlspace.com`: Laravel 12 + Inertia Vue 3 + Tailwind CSS + Breeze + Sanctum + Ziggy + `@heroicons/vue`.

## Goal

Deliver a working, tested Laravel 12 + Inertia Vue 3 foundation with complete DB schema, Eloquent models, plan quota service, Breeze authentication, and `/author/sites` CRUD.

## Scope

1. Initialize Git repo in `/Users/wiserbit/Code/HelpBubble` (preserving `PLAN.md` and `.github/agents/`).
2. Scaffold Laravel 12, install `inertiajs/inertia-laravel`, `laravel/sanctum`, `tightenco/ziggy`, `laravel/breeze` (Vue + Inertia stack), and `@heroicons/vue`.
3. Create `config/helpbubble.php` with `plans` (`free`, `starter`, `pro`), `llm`, and `crawler` config driven by `.env` (`LLM_BASE_URL`, `LLM_API_KEY`, `LLM_MODEL`, `LLM_TIMEOUT`). Update `.env.example` accordingly.
4. Create migrations & Eloquent models + factories for: `users` (plan & billing columns), `sites`, `knowledge_pages`, `knowledge_snippets`, `conversations`, `messages`, `leads`, `usage_monthly`.
5. Implement `App\Services\PlanQuotaService` (checks site count cap, page count cap, monthly AI reply cap, badge requirement, auto-recrawl eligibility) and `App\Policies\SitePolicy`.
6. Implement `/author` route group (`author.dashboard`, `author.sites.*`, `author.profile.*`), redirecting `/dashboard` -> `/author/dashboard`.
7. Implement `Author\SiteController` (index, store, show/edit, update, destroy, regenerateKey, updateWidgetSettings, updateAllowedDomains) with proper authorization and plan site-limit enforcement.
8. Add feature tests covering registration/login, `/author/sites` CRUD, `hb_` key generation, `allowed_domains` normalization, authorization isolation across users, and Free/Starter/Pro site limits.
9. Update `.github/agents/helpbubble-foundation-v1.stages.md` and `.github/agents/helpbubble-foundation-v1.notes.md`.

## Non-goals

- Do not implement the crawler, LLM chat proxy, `widget.js`, or full polished public/dashboard pages (keep starter Breeze/Inertia layout clean and compiling).

## Constraints

- Do not commit `.env` or secrets.
- Ensure `php artisan test` and `npm run build` both pass before finishing.

## Acceptance checks

1. `php artisan migrate:fresh` succeeds on SQLite.
2. `php artisan test` passes 100%.
3. `npm run build` passes cleanly.

## Deliverables

1. Working Laravel 12 + Inertia Vue 3 repo in `/Users/wiserbit/Code/HelpBubble`.
2. Migrations, models, factories, `config/helpbubble.php`, `PlanQuotaService`, `SitePolicy`, `Author\SiteController`, and feature tests.

## Evidence to record

- List of created migrations/models/controllers, `php artisan test` output, and `npm run build` output in `helpbubble-foundation-v1.notes.md`.
