# Agent: helpbubble-ai-engine-v1 — notes

## Context

Mission 2 of HelpBubble AI MVP. Implements the complete backend intelligence layer: safe crawling, Markdown distillation, LLM chat proxy, Origin/quota/rate-limit enforcement, email handoff, 1-Click Teach, and 10-Second Live Demo endpoints.

## Decisions

- Use an OpenAI-compatible HTTP client (`LlmProviderService`) reading `config('helpbubble.llm')` so Luna, OpenAI, OpenRouter, or any local/cloud OpenAI-compatible endpoint can be swapped via `.env`.
- Include explicit `[UNANSWERED]` protocol in the system prompt so the backend reliably flags unanswered questions without brittle heuristics, while stripping the tag before returning `reply` to the visitor.
- Provide a clean fallback reply when `LLM_API_KEY` is empty in local dev so first-run testing never crashes with an unhandled exception.

## TODO

- [x] Implement SSRF validator, Markdown distiller, and SiteCrawlerService.
- [x] Implement LlmProviderService, Widget API, Demo API, and LeadHandoffMail.
- [x] Implement Owner KB & 1-Click Teach endpoints and full test suite.

## Completed Artifacts

- **Routing, CORS & Rate Limiting:** `bootstrap/app.php` (enabled `routes/api.php`), `routes/api.php`, `config/cors.php` (`api/widget/*`, `api/demo/*` + `OPTIONS` preflight), `app/Providers/AppServiceProvider.php` (`widget-chat`, `widget-handoff`, `demo-crawl`, `demo-chat` IP rate limiters).
- **Services & Jobs:**
  - `app/Services/SsrfUrlValidator.php` (strict `http`/`https`, IPv4/IPv6 CIDR blocking, IPv4-mapped IPv6, injectable DNS resolver)
  - `app/Services/TokenEstimator.php` (`ceil(mb_strlen($text) / 4)` + truncation helper)
  - `app/Services/HtmlToMarkdownDistiller.php` (DOM-based noise stripping + compact Markdown conversion)
  - `app/Services/SiteCrawlerService.php` + `app/Jobs/CrawlSiteJob.php` (`sitemap.xml` + same-host BFS crawl, plan page limit, max 3 SSRF-validated redirects, 2 MB response cap, `knowledge_pages` upsert & `site.token_count` recalculation)
  - `app/Services/LlmProviderService.php` (OpenAI-compatible `/chat/completions`, `prompt_cache_key`, page-aware context, tone support, strict no-hallucination prompt, `[UNANSWERED]` detection/stripping, blank-key local fallback, 3-bullet `summarizeForHandoff`)
  - `app/Services/OriginWhitelistService.php` (`Origin`/`Referer` host enforcement with wildcard support)
- **Mail & Views:** `app/Mail/LeadHandoffMail.php`, `resources/views/emails/lead-handoff.blade.php`.
- **API Controllers:** `app/Http/Controllers/Api/WidgetApiController.php`, `app/Http/Controllers/Api/DemoApiController.php`.
- **Author KB & Teach Controllers & Routes:** `app/Http/Controllers/Author/KnowledgeBaseController.php`, `app/Http/Controllers/Author/SnippetController.php`, `app/Http/Controllers/Author/ConversationTeachController.php`, registered in `routes/web.php` under `/author/sites/{site}/...`.
- **Tests:**
  - `tests/Unit/SsrfUrlValidatorTest.php`
  - `tests/Unit/HtmlToMarkdownDistillerTest.php`
  - `tests/Feature/SiteCrawlerServiceTest.php`
  - `tests/Feature/Api/WidgetApiTest.php`
  - `tests/Feature/Api/DemoApiTest.php`
  - `tests/Feature/Author/KnowledgeBaseAndTeachTest.php`

## Verification Evidence

- `php artisan test`: PASSED (`Tests: 83 passed (321 assertions)`, Duration: 1.79s).
