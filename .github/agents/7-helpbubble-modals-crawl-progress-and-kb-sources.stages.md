# Agent: 7-helpbubble-modals-crawl-progress-and-kb-sources — stages

## Current stage

- [x] Stage 7A — Migration (`crawl_status`, `crawl_progress` on `sites`; `source` on `knowledge_pages`) + `SiteCrawlerService` live progress updates & `crawlSingleUrl()`
- [x] Stage 7B — Backend endpoints: JSON-capable `SiteController@store`, `GET /author/sites/{site}/crawl-status`, `POST /author/sites/{site}/pages/url`, `POST /author/sites/{site}/pages/upload`
- [x] Stage 7C — Upgrade `Modal.vue` (matching `webintoappv3`) + build `CreateSiteModal.vue` and reusable `CrawlProgressModal.vue`
- [x] Stage 7D — Wire `CreateSiteModal` & `CrawlProgressModal` into `Dashboard.vue`, `Sites/Index.vue`, `Sites/Show.vue`, and `Sites/Knowledge.vue`, plus Add Specific URL & File Upload modals in `Knowledge.vue`
- [x] Stage 7E — Add feature tests for single-URL (external + SSRF + page cap), file upload, crawl-status endpoint, and JSON site creation; verify build & tests

## Acceptance checks

- [x] `php artisan migrate` succeeds without wiping local SQLite data
- [x] `npm run build` succeeds and `public/widget.js` < 15,360 bytes gzipped (`7,857` bytes)
- [x] `php artisan test` passes 100% (`108 passed, 587 assertions`)
- [x] `node --test tests/js/widget.test.mjs` passes (`6/6`)

## Next

- [x] Mission 7 complete — ready for user verification or Mission 8
