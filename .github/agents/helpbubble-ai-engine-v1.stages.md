# Agent: helpbubble-ai-engine-v1 — stages

## Current stage

- [x] Stage 3A — Build `SsrfUrlValidator`, `HtmlToMarkdownDistiller`, `TokenEstimator`, `SiteCrawlerService`, and `CrawlSiteJob`
- [x] Stage 3B — Build Knowledge Base endpoints (crawl trigger, page toggle/delete, custom Q&A snippets CRUD, token totals)
- [x] Stage 4A — Build `LlmProviderService` (OpenAI-compatible + prompt caching + strict no-hallucination prompt + unanswered detection)
- [x] Stage 4B — Build Widget API (`/api/widget/{siteKey}/{config,chat,handoff}`) with Origin whitelist, per-IP rate limiting, monthly quota, and `LeadHandoffMail`
- [x] Stage 4C — Build 10-Second Live Demo API (`/api/demo/crawl`, `/api/demo/chat`) and 1-Click Teach endpoint
- [x] Stage 4D — Write & pass comprehensive unit + feature tests for SSRF, distiller, crawler, chat proxy, Origin enforcement, quotas, handoff email, and 1-Click Teach

## Acceptance checks

- [x] `php artisan test` passes all existing + new AI Engine tests (`83 passed (321 assertions)`)
- [x] SSRF tests prove localhost, `10.x`, `169.254.169.254`, `::1`, and `file://` are blocked
- [x] Origin whitelist tests prove unauthorized `Origin` returns `403` and allowed domain succeeds
- [x] Quota tests prove exceeding monthly plan replies returns `429`

## Next

- [x] Mission 2 complete; ready for Mission 4 dashboard UI integration.
