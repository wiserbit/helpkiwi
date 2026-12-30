# Agent: helpbubble-ai-engine-v1 — prompt

## Context

Target repo: `/Users/wiserbit/Code/HelpBubble`. Mission 1 (`helpbubble-foundation-v1`) has created the Laravel 12 app, migrations, models, `config/helpbubble.php`, `PlanQuotaService`, and `/author/sites` CRUD.
Read `.github/agents/helpbubble-ai-engine-v1.instructions.md` and `.github/agents/helpbubble-foundation-v1.notes.md` first.

## Goal

Implement Stages 3–4: SSRF-safe crawler + Markdown distiller, Knowledge Base management endpoints, OpenAI-compatible LLM chat proxy with prompt caching & Origin/quota/rate-limit security, Email Handoff with 3-bullet AI summary, 1-Click Teach, and 10-Second Live Demo API endpoints.

## Scope

1. `App\Services\SsrfUrlValidator` — Strict IPv4/IPv6 private/loopback/link-local/reserved blocking, `http`/`https` only, redirect re-validation.
2. `App\Services\HtmlToMarkdownDistiller` + `App\Services\TokenEstimator` — Strips scripts/styles/nav/header/footer/aside/svg/iframe and converts clean content to compact Markdown with token estimate.
3. `App\Services\SiteCrawlerService` + `App\Jobs\CrawlSiteJob` — Crawls primary URL + `sitemap.xml` / same-host links up to plan page limit, upserts `knowledge_pages`, recalculates `site.token_count` and `last_crawled_at`.
4. `App\Services\LlmProviderService` — OpenAI-compatible `/chat/completions` client with `.env` config, prompt caching support, page-aware context (`page_url`, `page_title`), tone support (`professional`/`friendly`/`concise`), strict no-hallucination rule, `[UNANSWERED]` detection, and 3-bullet handoff summary generator.
5. `App\Http\Controllers\Api\WidgetApiController` (`GET /api/widget/{siteKey}/config`, `POST /api/widget/{siteKey}/chat`, `POST /api/widget/{siteKey}/handoff`) + `App\Services\OriginWhitelistService` + CORS headers for widget routes + per-IP throttle + monthly quota enforcement.
6. `App\Mail\LeadHandoffMail` + Blade email template `resources/views/emails/lead-handoff.blade.php`.
7. `App\Http\Controllers\Api\DemoApiController` (`POST /api/demo/crawl`, `POST /api/demo/chat`) with IP throttling, SSRF protection, and 30-min cache storage.
8. Owner backend endpoints under `/author/sites/{site}/...` for crawl trigger, page enable/disable & delete, Q&A snippet CRUD, and 1-Click Teach (`POST /author/sites/{site}/conversations/{conversation}/teach`).
9. Unit & feature tests (all offline via `Http::fake()` and `Mail::fake()`) + update `helpbubble-ai-engine-v1.{notes,stages}.md`.

## Non-goals

- Do NOT modify `resources/widget/` or `public/widget.js`.
- Do NOT build Vue dashboard pages or Blade public marketing pages.

## Acceptance checks

1. `php artisan test` passes 100% including all new unit and feature tests.
2. SSRF, Origin whitelist, rate-limit, quota, unanswered tagging, 1-Click Teach, and email handoff tests all pass.

## Deliverables

1. Services, Job, Mail, API controllers, Author KB/Teach controllers, routes, and tests.
2. Updated `helpbubble-ai-engine-v1.stages.md` and `helpbubble-ai-engine-v1.notes.md`.
