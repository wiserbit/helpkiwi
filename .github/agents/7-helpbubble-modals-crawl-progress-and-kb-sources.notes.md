# Agent: 7-helpbubble-modals-crawl-progress-and-kb-sources — notes

## Context

Upgrades the site creation and Knowledge Base UX in `/Users/wiserbit/Code/HelpBubble`:
- `webintoappv3`-style polished modals (`Modal.vue`, `CreateSiteModal.vue`, `CrawlProgressModal.vue`)
- Auto-crawl on Add New Site with live progress modal, reused on Site Overview (`/author/sites/{site}`) and Knowledge Base (`/author/sites/{site}/knowledge`)
- Add Specific URL (including external URLs) and Markdown/Text file upload in Knowledge Base.

## Decisions

- Persist `crawl_status` and `crawl_progress` on `sites` so polling `/author/sites/{site}/crawl-status` works reliably with zero extra infra (no Redis/WebSockets required).
- Tag `knowledge_pages.source` (`crawl` | `url` | `upload`) so the Knowledge Base table can show a clean source badge for each entry.
- Validate uploaded file extensions explicitly (`.md`, `.markdown`, `.txt`) in `KnowledgeBaseController@upload` to avoid false MIME rejections for Markdown files while strictly blocking unsupported extensions.

## Completed

- [x] Added migration `2026_01_01_000011_add_crawl_progress_and_page_source_columns.php` and updated `Site` & `KnowledgePage` models.
- [x] Added live `crawl_status`/`crawl_progress` tracking to `SiteCrawlerService::crawlSite()` and external-URL-capable `SiteCrawlerService::crawlSingleUrl()` with SSRF validation and plan page cap checks.
- [x] Added JSON-capable `SiteController@store`, `KnowledgeBaseController@crawl`, `GET /author/sites/{site}/crawl-status`, `POST /author/sites/{site}/pages/url`, and `POST /author/sites/{site}/pages/upload`.
- [x] Upgraded `Modal.vue` (`webintoappv3` style) and built `CreateSiteModal.vue` and `CrawlProgressModal.vue`.
- [x] Wired modals into `Dashboard.vue`, `Sites/Index.vue`, `Sites/Show.vue`, and `Sites/Knowledge.vue` (including Add Specific URL modal, Upload File modal, source badges, and `Modal.vue`-based Markdown preview).
- [x] Added feature tests in `tests/Feature/Author/KnowledgeBaseAndTeachTest.php` and verified `php artisan migrate`, `npm run build`, `php artisan test` (108 passed), and `node --test tests/js/widget.test.mjs` (6 passed).
